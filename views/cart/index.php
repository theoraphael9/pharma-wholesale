<?php

use app\models\Cart;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\helpers\ArrayHelper;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'My Shopping Cart';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="cart-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <?php if ($dataProvider->getTotalCount() > 0): ?>
        <div class="cart-summary mb-3">
            <p class="alert alert-info">
                <strong>Cart Summary:</strong> You have <?= $dataProvider->getTotalCount() ?> item(s) in your cart.
            </p>
        </div>

        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],

                [
                    'attribute' => 'product_id',
                    'label' => 'Product Name',
                    'value' => function ($model) {
                        return $model->product ? Html::encode($model->product->name) : 'N/A';
                    },
                ],
                [
                    'attribute' => 'quantity',
                    'label' => 'Quantity',
                    'headerOptions' => ['style' => 'width:100px;'],
                ],
                [
                    'label' => 'Unit Price',
                    'value' => function ($model) {
                        return $model->product ? 'TZS ' . number_format($model->product->price, 2) : 'N/A';
                    },
                ],
                [
                    'label' => 'Subtotal',
                    'value' => function ($model) {
                        return $model->product ? 'TZS ' . number_format($model->quantity * $model->product->price, 2) : 'N/A';
                    },
                ],
                [
                    'class' => ActionColumn::className(),
                    'header' => 'Actions',
                    'template' => '{view} {update} {delete}',
                    'buttons' => [
                        'view' => function ($url, $model, $key) {
                            return Html::a('View', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-info']);
                        },
                        'update' => function ($url, $model, $key) {
                            return Html::a('Edit', ['update', 'id' => $model->id], ['class' => 'btn btn-sm btn-warning']);
                        },
                        'delete' => function ($url, $model, $key) {
                            return Html::a('Remove', ['delete', 'id' => $model->id], [
                                'class' => 'btn btn-sm btn-danger',
                                'data' => [
                                    'confirm' => 'Are you sure you want to remove this item from your cart?',
                                    'method' => 'post',
                                ],
                            ]);
                        },
                    ],
                ],
            ],
        ]); ?>

        <div class="cart-actions mt-4">
            <div class="row">
                <div class="col-md-6">
                    <?= Html::a('Continue Shopping', ['/product/index'], ['class' => 'btn btn-secondary btn-lg']) ?>
                </div>
                <div class="col-md-6 text-end">
                    <?= Html::a('Proceed to Checkout', ['checkout'], ['class' => 'btn btn-success btn-lg']) ?>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <p>Your cart is empty! Start shopping now.</p>
            <?= Html::a('Browse Products', ['/product/index'], ['class' => 'btn btn-primary btn-lg']) ?>
        </div>
    <?php endif; ?>

</div>
