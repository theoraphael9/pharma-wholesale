<?php

use app\models\Product;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use Yii;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Products';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="product-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php if (!Yii::$app->user->isGuest && Yii::$app->user->identity->isAdmin()): ?>
        <p>
            <?= Html::a('Create Product', ['create'], ['class' => 'btn btn-success']) ?>
        </p>
    <?php endif; ?>


    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            'id',
            [
                'attribute' => 'category_id',
                'label' => 'Category',
                'value' => function ($model) {
                    return $model->category ? Html::encode($model->category->name) : 'N/A';
                },
            ],
            'name',
            [
                'attribute' => 'price',
                'label' => 'Price (TZS)',
                'value' => function ($model) {
                    return number_format($model->price, 2);
                },
            ],
            [
                'attribute' => 'stock_qty',
                'label' => 'Stock',
            ],
            [
                'class' => ActionColumn::className(),
                'header' => 'Actions',
                'template' => '{view} {update} {delete} {add-to-cart}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a('View', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-info']);
                    },
                    'update' => function ($url, $model, $key) {
                        if (!Yii::$app->user->isGuest && Yii::$app->user->identity->isAdmin()) {
                            return Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-sm btn-warning']);
                        }
                        return '';
                    },
                    'delete' => function ($url, $model, $key) {
                        if (!Yii::$app->user->isGuest && Yii::$app->user->identity->isAdmin()) {
                            return Html::a('Delete', ['delete', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-danger',
                                'data' => [
                                    'confirm' => 'Are you sure?',
                                    'method' => 'post',
                                ],
                            ]);
                        }
                        return '';
                    },
                    'add-to-cart' => function ($url, $model, $key) {
                        if (!Yii::$app->user->isGuest && !Yii::$app->user->identity->isAdmin()) {
                            return Html::a('🛒 Add', ['/cart/add-to-cart', 'productId' => $model->id], [
                                'class' => 'btn btn-sm btn-success',
                                'data' => ['method' => 'post'],
                            ]);
                        }
                        return '';
                    },
                ],
            ],
        ],
    ]); ?>


</div>
