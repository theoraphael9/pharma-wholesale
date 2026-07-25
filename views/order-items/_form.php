<?php

use app\models\Order;
use app\models\Product;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\OrderItems $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="order-items-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'order_id')->dropDownList(
        ArrayHelper::map(Order::find()->all(), 'id', function ($order) {
            return 'Order #' . $order->id;
        }),
        ['prompt' => 'Select Order']
    )->label('Order') ?>

    <?= $form->field($model, 'product_id')->dropDownList(
        ArrayHelper::map(Product::find()->all(), 'id', 'name'),
        ['prompt' => 'Select Product']
    )->label('Product Name') ?>

    <?= $form->field($model, 'quantity')->textInput() ?>

    <?= $form->field($model, 'unit_price')->textInput(['maxlength' => true]) ?>

    <?php // Subtotal is calculated automatically from quantity and unit price ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
