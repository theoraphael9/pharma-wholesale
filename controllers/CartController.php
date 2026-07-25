<?php

namespace app\controllers;

use Yii;
use app\models\Cart;
use app\services\CartService;
use yii\data\ActiveDataProvider;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Response;
use yii\web\JsonResponseFormatter;

/**
 * CartController implements the CRUD actions for Cart model.
 */
class CartController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'access' => [
                    'class' => AccessControl::class,
                    'denyCallback' => function ($rule, $action) {
                        if (Yii::$app->user->isGuest) {
                            Yii::$app->response->redirect(['/site/login'])->send();
                            exit;
                        }
                        throw new ForbiddenHttpException('You are not authorized to perform this action.');
                    },
                    'rules' => [
                        [
                            'allow' => true,
                            'roles' => ['@'],
                            'matchCallback' => function ($rule, $action) {
                                $cartId = Yii::$app->request->get('id');
                                if (in_array($action->id, ['index', 'checkout', 'add-to-cart'], true)) {
                                    return true;
                                }
                                if ($cartId) {
                                    $cart = Cart::findOne($cartId);
                                    return $cart && $cart->user_id == Yii::$app->user->id;
                                }
                                return $action->id === 'create';
                            },
                        ],
                    ],
                ],
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists cart items for the current user.
     *
     * @return string
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Cart::find()->where(['user_id' => Yii::$app->user->id]),
            /*
            'pagination' => [
                'pageSize' => 50
            ],
            'sort' => [
                'defaultOrder' => [
                    'id' => SORT_DESC,
                ]
            ],
            */
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Cart model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Creates a new Cart model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new Cart();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Cart model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Cart model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Cart model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Cart the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Cart::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Checkout action - Convert cart to order
     * @return string|Response
     */
    public function actionCheckout()
    {
        if (Yii::$app->request->isPost) {
            $deliveryAddress = Yii::$app->request->post('delivery_address');
            $notes = Yii::$app->request->post('notes');
            
            try {
                $order = CartService::convertCartToOrder(
                    Yii::$app->user->id,
                    $deliveryAddress,
                    $notes
                );
                
                Yii::$app->session->setFlash('success', 'Order created successfully!');
                return $this->redirect(['order/view', 'id' => $order->id]);
            } catch (\Exception $e) {
                Yii::$app->session->setFlash('error', $e->getMessage());
                return $this->redirect(['index']);
            }
        }
        
        $cartItems = CartService::getCartItemsWithProducts(Yii::$app->user->id);
        $total = CartService::calculateCartTotal(Yii::$app->user->id);
        
        return $this->render('checkout', [
            'cartItems' => $cartItems,
            'total' => $total,
        ]);
    }

    /**
     * Add a product to cart via AJAX or redirect
     * @param int $productId Product ID to add
     * @param int $quantity Quantity to add (default 1)
     * @return Response JSON response or redirect
     */
    public function actionAddToCart($productId, $quantity = 1)
    {
        try {
            CartService::addToCart(Yii::$app->user->id, $productId, $quantity);
            
            if (Yii::$app->request->isAjax) {
                return $this->asJson([
                    'success' => true,
                    'message' => 'Product added to cart successfully!',
                ]);
            }
            
            Yii::$app->session->setFlash('success', 'Product added to cart!');
            return $this->redirect(['index']);
        } catch (\Exception $e) {
            if (Yii::$app->request->isAjax) {
                return $this->asJson([
                    'success' => false,
                    'message' => $e->getMessage(),
                ]);
            }
            
            Yii::$app->session->setFlash('error', $e->getMessage());
            return $this->redirect(Yii::$app->request->referrer ?: ['index']);
        }
    }
}
