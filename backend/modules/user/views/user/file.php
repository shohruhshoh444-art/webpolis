<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;
use mihaildev\elfinder\InputFile;

/** @var yii\web\View $this */
/** @var \backend\modules\user\models\UserFiles $model */

// Prepare translations for JavaScript
$translations = [
    'attention' => Yii::t('app', 'Diqqat!'),
    'maxFilesMessage' => Yii::t('app', 'Eng ko\'pi bilan 5 ta fayl qo\'shish mumkin!'),
    'infoTitle' => Yii::t('app', 'Ma\'lumot!'),
    'minFieldMessage' => Yii::t('app', 'Kamida bitta fayl maydoni bo\'lishi kerak!'),
    'close' => Yii::t('app', 'Yopish'),
];

$this->registerJs('var translations = ' . json_encode($translations) . ';', \yii\web\View::POS_HEAD);

$this->registerCss(<<<CSS
    .user-files-form {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        padding: 30px;
        margin: 20px 0;
        position: relative;
        overflow: hidden;
    }
    
    .user-files-form::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, rgba(182, 55, 52, 1) 0%, #165AB7 100%);
    }
    
    .form-header {
        margin-bottom: 30px;
        text-align: center;
    }
    
    .form-title {
        font-size: 24px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 8px;
        letter-spacing: -0.5px;
    }
    
    .form-subtitle {
        color: #7f8c8d;
        font-size: 14px;
        margin-bottom: 0;
    }
    
    .file-fields-container {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 25px;
        border: 2px dashed #e9ecef;
        transition: all 0.3s ease;
    }
    
    .file-fields-container:hover {
        border-color: #165AB7;
        background: #f1f8ff;
    }
    
    .file-fields-item {
        display: flex;
        align-items: stretch;
        gap: 15px;
        margin-bottom: 20px;
        padding: 20px;
        background: #ffffff;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        transition: all 0.3s ease;
        position: relative;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    
    .file-fields-item:hover {
        border-color: #165AB7;
        box-shadow: 0 4px 16px rgba(22, 90, 183, 0.1);
        transform: translateY(-2px);
    }
    
    .file-fields-item:last-child {
        margin-bottom: 0;
    }
    
    .file-name-wrapper {
        flex: 0 0 35%;
        display: flex;
        flex-direction: column;
    }
    
    .file-path-wrapper {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    .field-label {
        font-size: 12px;
        font-weight: 600;
        color: #495057;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .form-control {
        height: 44px;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        padding: 0 15px;
        font-size: 14px;
        transition: all 0.3s ease;
        background: #ffffff;
    }
    
    .form-control:focus {
        border-color: #165AB7;
        box-shadow: 0 0 0 3px rgba(22, 90, 183, 0.1);
        outline: none;
    }
    
    .input-group {
        display: flex;
        align-items: stretch;
    }
    
    .input-group .form-control {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
        border-right: none;
    }
    
    .input-group-btn {
        display: flex;
        align-items: stretch;
    }
    
    .input-group-btn .btn {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
        border-left: none;
        height: 44px;
        padding: 0 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(182, 55, 52, 1);
        border: 2px solid rgba(182, 55, 52, 1);
        color: white;
        transition: all 0.3s ease;
    }
    
    .input-group-btn .btn:hover {
        background: rgba(162, 35, 32, 1);
        border-color: rgba(162, 35, 32, 1);
        transform: translateY(-1px);
    }
    
    .action-btns {
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex: 0 0 auto;
        margin-left: 10px;
    }
    
    .remove-btn, .add-btn {
        width: 40px;
        height: 40px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        font-weight: 600;
    }
    
    .add-btn {
        background: linear-gradient(135deg, #165AB7, #1e7ce8);
        color: white;
        box-shadow: 0 2px 8px rgba(22, 90, 183, 0.3);
    }
    
    .add-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(22, 90, 183, 0.4);
    }
    
    .remove-btn {
        background: linear-gradient(135deg, rgba(182, 55, 52, 1), #c74545);
        color: white;
        box-shadow: 0 2px 8px rgba(182, 55, 52, 0.3);
    }
    
    .remove-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(182, 55, 52, 0.4);
    }
    
    .form-actions {
        display: flex;
        justify-content: center;
        gap: 15px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
        margin-top: 20px;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #165AB7, #1e7ce8);
        border: none;
        color: white;
        padding: 12px 30px;
        border-radius: 6px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 16px rgba(22, 90, 183, 0.3);
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 24px rgba(22, 90, 183, 0.4);
    }
    
    .file-counter {
        position: absolute;
        top: 10px;
        right: 15px;
        background: rgba(182, 55, 52, 1);
        color: white;
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 12px;
        font-weight: 600;
    }
    
    .max-files-warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        color: #856404;
        padding: 12px 16px;
        border-radius: 6px;
        margin-bottom: 20px;
        font-size: 14px;
        display: none;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .user-files-form {
            padding: 20px;
            margin: 10px;
        }
        
        .file-fields-item {
            flex-direction: column;
            gap: 15px;
            padding: 15px;
        }
        
        .file-name-wrapper,
        .file-path-wrapper {
            flex: 1 1 100%;
        }
        
        .action-btns {
            flex-direction: row;
            justify-content: center;
            margin-left: 0;
        }
        
        .form-title {
            font-size: 20px;
        }
    }
    
    @media (max-width: 480px) {
        .user-files-form {
            padding: 15px;
        }
        
        .file-fields-container {
            padding: 15px;
        }
        
        .file-fields-item {
            padding: 12px;
        }
        
        .form-control {
            height: 40px;
        }
        
        .input-group-btn .btn {
            height: 40px;
            padding: 0 12px;
        }
        
        .remove-btn, .add-btn {
            width: 36px;
            height: 36px;
        }
    }
    
    /* Animation */
    .file-fields-item {
        animation: slideIn 0.3s ease;
    }
    
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
CSS);

$this->registerJs(<<<JS
const basename = path => path.split('/').pop();

function addRowWithFile(name, path) {
    const idx = $('#file-fields-wrapper .file-fields-item').length;

    let tpl = $('#file-fields-wrapper .file-fields-item:first').clone();
    tpl.find('input[name*="file_name"]').val(name);
    tpl.find('input[name*="file_path"]').val();

    // fix names & ids
    tpl.find('input').each(function () {
        console.log($(this))
        let n = $(this).attr('name');
        if (n) $(this).attr('name', $(this).attr('name') + '[' + idx + ']');
        let id = $(this).attr('id');
        if (id) $(this).attr('id', id.replace(/\d+$/, idx));
    });

    tpl.find('.elfinder-input').val(path);   // for cosmetic reasons
    tpl.find('.file-counter').remove();

    $('#file-fields-wrapper').append(tpl);
}
$('input[name="UserFiles[file_path]"]').on('change', function () {
    const files = $(this).val();           // "path1,path2,path3"
    if (!files) return;

    files.split(',').forEach((path, idx) => {
        addRowWithFile(basename(path), path.trim());
    });

    $('#file-fields-wrapper .file-fields-item:first').remove();
});
JS);


?>

<div class="user-files-form">
    <div class="form-header">
        <h2 class="form-title"><?= Yii::t('app', 'Fayllarni yuklash') ?></h2>
        <p class="form-subtitle"><?= Yii::t('app', 'Loyihangiz uchun zarur fayllarni tanlang va yuklang') ?></p>
    </div>

    <?php $form = ActiveForm::begin(['options' => ['class' => 'modern-form']]); ?>

    <div class="file-fields-container">
        <div id="file-fields-wrapper">
            <div class="file-fields-item">
                <!--                <span class="file-counter">1/5</span>-->

                <div class="file-name-wrapper">
                    <label class="field-label"><?= Yii::t('app', 'Fayl nomi') ?></label>
                    <?= Html::activeTextInput($model, 'file_name', [
                        'class' => 'form-control',
                        'placeholder' => Yii::t('app', 'Faylga nom bering...'),
                    ]) ?>
                </div>

                <div class="file-path-wrapper">
                    <label class="field-label"><?= Yii::t('app', 'Fayl manzili') ?></label>
                    <?= InputFile::widget([
                        'controller'    => 'elfinder',
                        'path'          => '/category/files',
                        'name'          => 'UserFiles[file_path]',
                        'multiple' => true,
                        'options'       => [
                            'class' => 'form-control elfinder-input',
                            'id' => 'file-path-0',
                            'placeholder' => Yii::t('app', 'Faylni tanlang...')
                        ],
                        'buttonOptions' => ['class' => 'btn btn-warning'],
                        'buttonName'    => '<i class="fas fa-folder-open"></i>',
                        'template'      => '<div class="input-group">{input}<span class="input-group-btn">{button}</span></div>',
                    ]) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <?= Html::submitButton('<i class="fas fa-save"></i> ' . Yii::t('app', 'Saqlash'), [
            'class' => 'btn btn-primary',
            'id' => 'submit-btn'
        ]) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
