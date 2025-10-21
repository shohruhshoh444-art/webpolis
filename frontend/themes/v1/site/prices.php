<!DOCTYPE html>
<html lang="uz">
<head>
    <style>
        .custom-gradient {
            /*background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);*/
            background: var(--primary-red);
        }
        .price-viloyat {
            /*background: linear-gradient(135deg, #ffeaa7 0%, #fab1a0 100%);*/
            background: var(--primary-red);
            color: #fff;
        }
        .price-toshkent {
            /*background: linear-gradient(135deg, #2d3436 0%, #636e72 100%);*/
            background: var(--primary-red);
            color: #fff;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }
        .hover-effect:hover {
            transform: scale(1.05);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-lg border-0 rounded-3">

                <div class="card-header custom-gradient text-white text-center py-4 position-relative">
                    <div class="position-absolute top-0 end-0 m-3">
                        <span class="badge bg-white text-danger fs-6 px-3 py-2"><?= Yii::t('app', 'WEBPOLIS') ?></span>
                    </div>
                    <h1 class="display-5 fw-bold mb-2"><?= Yii::t('app', 'Avtomobil Sug\'urta Tariflari') ?></h1>
                    <p class="lead mb-0"><?= Yii::t('app', 'Eng qulay narxlarda ishonchli himoya') ?></p>
                </div>

                <div class="card-body p-5">

                    <div class="mb-5">
                        <h2 class="h3 text-danger mb-4 border-bottom border-danger pb-2">
                            <i class="fas fa-shield-alt me-2"></i><?= Yii::t('app', 'Cheklovli Sug\'urta') ?>
                        </h2>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="custom-gradient text-white">
                                <tr>
                                    <th class="py-3"><?= Yii::t('app', 'Transport turi') ?></th>
                                    <th class="py-3 text-center"><?= Yii::t('app', 'Viloyatlar') ?></th>
                                    <th class="py-3 text-center"><?= Yii::t('app', 'Toshkent shahri') ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-car text-danger me-2"></i>
                                        <?= Yii::t('app', 'Yengil avtomobillar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect"> <?= Yii::t('app', '40 000 so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '56 000 so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-truck text-danger me-2"></i>
                                        <?= Yii::t('app', 'Yuk avtomobillar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '48 000 so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '67 200 so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-bus text-danger me-2"></i>
                                        <?= Yii::t('app', 'Avtobus va mikroavtobuslar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '48 000 so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '67 200 so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-motorcycle text-danger me-2"></i>
                                        <?= Yii::t('app', 'Boshqa transport') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '16 000 so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '22 400 so\'m') ?></span>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mb-5">
                        <h2 class="h3 text-danger mb-4 border-bottom border-danger pb-2">
                            <i class="fas fa-infinity me-2"></i><?= Yii::t('app', 'Cheklovsiz Sug\'urta') ?>
                        </h2>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="custom-gradient text-white">
                                <tr>
                                    <th class="py-3"><?= Yii::t('app', 'Transport turi') ?></th>
                                    <th class="py-3 text-center"><?= Yii::t('app', 'Viloyatlar') ?></th>
                                    <th class="py-3 text-center"><?= Yii::t('app', 'Toshkent shahri') ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-car text-danger me-2"></i>
                                        <?= Yii::t('app', 'Yengil avtomobillar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect"><?= Yii::t('app', '120 000 so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect">168 000 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-truck text-danger me-2"></i>
                                        <?= Yii::t('app', 'Yuk avtomobillar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect">144 000 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect">201 600 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-bus text-danger me-2"></i>
                                        <?= Yii::t('app', 'Avtobus va mikroavtobuslar') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect">144 000 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect">201 600 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-3 fw-bold">
                                        <i class="fas fa-motorcycle text-danger me-2"></i>
                                        <?= Yii::t('app', 'Boshqa transport') ?>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-viloyat fs-6 px-3 py-2 hover-effect">48 000 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                    <td class="text-center py-3">
                                        <span class="badge price-toshkent fs-6 px-3 py-2 hover-effect">67 200 <?= Yii::t('app', 'so\'m') ?></span>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>