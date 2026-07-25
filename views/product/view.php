<?php

use yii\helpers\Html;
use yii\widgets\DetailView;
use Yii;

/** @var yii\web\View $this */
/** @var app\models\Product $model */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => 'Products', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
\yii\web\YiiAsset::register($this);
?>
<div class="product-view">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?php if (!Yii::$app->user->isGuest && Yii::$app->user->identity->isAdmin()): ?>
            <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif; ?>
        
        <?php if (!Yii::$app->user->isGuest && !Yii::$app->user->identity->isAdmin()): ?>
            <?= Html::a('Add to Cart', ['/cart/add-to-cart', 'productId' => $model->id, 'quantity' => 1], [
                'class' => 'btn btn-success btn-lg',
                'data' => ['method' => 'post'],
            ]) ?>
        <?php endif; ?>
        
        <?= Html::a('Back to Products', ['index'], ['class' => 'btn btn-secondary']) ?>
    </p>

    <?= DetailView::widget([
        'model' => $model,
        'attributes' => [
            'id',
            [
                'attribute' => 'category_id',
                'label' => 'Category',
                'value' => $model->category ? Html::encode($model->category->name) : 'N/A',
            ],
            'name',
            'description:ntext',
            [
                'attribute' => 'price',
                'value' => 'TZS ' . number_format($model->price, 2),
            ],
            [
                'attribute' => 'stock_qty',
                'label' => 'Stock Quantity',
            ],
            [
                'attribute' => 'moq',
                'label' => 'Minimum Order Quantity',
            ],
            'manufacturer',
            'dosage_form',
            'image',
            'status',
            'created_at',
            'updated_at',
        ],
    ]) ?>

</div>
