<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $model \backend\models\parts\HtmlParts */

?>
    <section class="about">
        <div class="container-lg container-fluid position-relative d-flex justify-content-center">
            <div class="we position-relative">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/circle-top.svg"
                     class="position-absolute circle-top z-n1" alt="">
                <div class="row d-flex align-items-center position-relative justify-content-between z-3">
                    <div class="col-1 d-none d-xl-block"></div>
                    <div class="col-xl-6 order-2 order-md-1 col-md-7 col-12 mb-md-5  ps-md-5 ps-xl-0">
                        <h2 class="fw-bold text-center text-md-start"><?= Yii::t('frontend', 'Biz kelajak haqida qayg‘uramiz!') ?></h2>
                        <p class="fw-medium text-center text-md-start"><?= Yii::t('frontend', 'Sizning tinchligingiz va xavfsizlaringiz biz
                            uchun eng muhim. WebPolis sizga turli sug‘urta xizmatlarini taklif qiladi — avtomobil,
                            sog‘liq, uy-xo‘jaligi va sayohatlaringizni xavfsiz qoplang. Kelajak oldidan qo‘rqmang,biz sizga tayanishingiz mumkin bo‘lgan kafolatni beramiz.') ?>
                        </p>
                    </div>
                    <div class="col-md-5 co-12 mb-4 order-1 order-md-2">
                        <div class="we-image d-flex justify-content-md-end align-items-center justify-content-center align-items-md-end">
                            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/kontract-image.svg" class=""
                                 alt="">
                        </div>
                    </div>
                </div>

                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/circle-bottom.svg"
                     class="position-absolute circle-bottom" alt="">
            </div>
            <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/about-plus.svg"
                 class="position-absolute about-plus" alt="">
        </div>
    </section>

    <section class="partner">
        <div class="container-lg container-fluid  d-flex flex-column align-items-center justify-content-center">
            <div class="partner-in">
                <div class="kalkulator-title text-center mb-4">
                    <h1 class="fw-bold"><?= Yii::t('frontend', 'Bizning sug‘urta hamkorlarimiz') ?></h1>
                </div>
            </div>
        </div>

        <div class="marquee">
            <div class="marquee-track">
                <!-- 1-5: asl rasmlar -->
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/neo-insurance.svg" alt="neo"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/ingo-insurance.svg" alt="ingo"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/may-insurance.svg" alt="may"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/inson-insurance.svg" alt="inson"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/kapital-insurance.svg"
                             alt="kapital" class="card__img">
                    </div>
                </article>

                <!-- 6-10: nusxa uchun, cheksiz aylanish -->
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/neo-insurance.svg" alt="neo"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/ingo-insurance.svg" alt="ingo"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/may-insurance.svg" alt="may"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/inson-insurance.svg" alt="inson"
                             class="card__img">
                    </div>
                </article>
                <article class="card__article">
                    <div class="card__image">
                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/kapital-insurance.svg"
                             alt="kapital" class="card__img">
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="all-insurance">

            <div class="container-fluid container-lg all-insuranse-cards">
                <div class="row g-xl-5 g-4 g-0 justify-content-center">
                    <div class="col-xl-6 col-lg-8 col-md-11 col-11">
                        <div class="all-insurance-card  p-4 d-md-flex align-items-center">
                            <div class="all-description d-flex flex-column align-items-center align-items-md-start">
                                <h3 class="fw-bold text-center text-md-start"><?= Yii::t('frontend', 'Avtomobil sug‘urtasi') ?></h3>
                                <p class="fw-normal mb-4 text-center text-md-start"><?= Yii::t('frontend', 'Agar haydovchi yoʻl
                                    avtotransport hodisasi sodir boʻlgan holda, jabrlangan koʻrinishdagi
                                    shikastlanish uchun hamyonidan toʻlashga majbur boʻlmaydi. Zararni sug\'urta
                                    kompaniyasi qoplab beradi.') ?></p>
                                <button class="fw-medium"><?= Yii::t('frontend', 'Batafsil') ?></button>
                            </div>

                            <div class="card-all-image d-flex justify-content-center">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/avto-all-image.png"
                                     class="" alt="">
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-8 col-md-11 col-11">
                        <div class="all-insurance-card  p-4 d-md-flex align-items-center">
                            <div class="all-description d-flex flex-column align-items-center align-items-md-start">
                                <h3 class="fw-bold text-center text-md-start"><?= Yii::t('frontend', 'Sayohat sug\'urtasi') ?></h3>
                                <p class="fw-normal mb-4 text-center text-md-start"><?= Yii::t('frontend', 'Qayerga borishingizdan qat’i
                                    nazar, WebPolis sayohat sug‘urtasi sizni noxush ahvol, sog‘liq muammolari yoki
                                    bekor bo‘lgan rejslardan himoya qiladi. Barcha xavflarni bizga topshiring — siz
                                    esa sayohatingizdan zavq oling!') ?></p>
                                <button class="fw-medium"><?= Yii::t('frontend', 'Batafsil') ?></button>
                            </div>

                            <div class="card-all-image d-flex justify-content-center">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/travel-all-image.png"
                                     class="" alt="">
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-8 col-md-11 col-11">
                        <div class="all-insurance-card  p-4 d-md-flex align-items-center">
                            <div class="all-description d-flex flex-column align-items-center align-items-md-start">
                                <h3 class="fw-bold text-center text-md-start"><?= Yii::t('frontend', 'Tibbiy sug\'urta') ?></h3>
                                <p class="fw-normal mb-4 text-center text-md-start"><?= Yii::t('frontend', 'WebPolis tibbiy sug‘urtasi
                                    orqali siz va oilangizga kerakli davolash, tekshiruvlar va ekstranot holatlarda
                                    yordamni oldindan ta’minlang. Shifokorlarga ishonch bilan murojaat qiling —
                                    sarfaringiz esa biz qoplaymiz!') ?></p>
                                <button class="fw-medium"><?= Yii::t('frontend', 'Batafsil') ?></button>
                            </div>

                            <div class="card-all-image d-flex justify-content-center">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/mede-all-image.png"
                                     class="" alt="">
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6 col-lg-8 col-md-11 col-11">
                        <div class="all-insurance-card  p-4 d-md-flex align-items-center">
                            <div class="all-description d-flex flex-column align-items-center align-items-md-start">
                                <h3 class="fw-bold mb-4 text-center text-md-start"><?= Yii::t('frontend', 'Sug‘urta orqali qancha tejashingiz mumkinligini ko‘ring') ?></h3>
                                <button class="fw-medium"><?= Yii::t('frontend', 'Batafsil') ?></button>
                            </div>

                            <div class="card-all-image d-flex justify-content-center">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/safe-all-image.png"
                                     class="fit" alt="">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

    </section>

    <section class="complete">
        <div class="container-fluid container-lg d-flex align-items-center justify-content-center">
            <div class="full-complete">
                <div class="image">
                    <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/company-line.svg" class="w-100"
                         alt="">
                </div>

                <div class="row align-items-center justify-content-center">
                    <div class="col-xl-6 col-lg-8 col-11  mb-5">
                        <div class="complete-description">
                            <h3 class="fw-semibold mb-4 text-center text-xl-start"><?= Yii::t('frontend', 'Biz haqimizda') ?></h3>
                            <p class="fw-medium text-center text-xl-start">
                                <?= Yii::t('frontend', 'WebPolis — Sizning kelajagingizga
                                ishonchli kafolat!
                                WebPolis — bu sizning oilangiz, mulkingiz va tinchligingizni xavfsiz qoplovchi
                                zamonaviy sug‘urta kompaniyasi. Avtopolisdan boshlab sog‘liq yoki uy-hojaligigacha
                                bo‘lgan turli xizmatlar orqali har bir kuni siz xavfsiz, ishonch bilan
                                o\'tkazishingizni ta\'minlaymiz.
                                Siz hayotingizga qayg\'urayotgan joyda, biz esa sizning orqangizni himoya
                                qilyapmiz.WebPolis — Kelajak uchun xavfsiz echim.') ?>
                            </p>
                        </div>
                    </div>

                    <div class="col-xl-6 col-lg-8 col-11 ">
                        <div class="statistics">
                            <div
                                    class="experience align-items-center justify-content-xl-end justify-content-center">
                                <div class="p-2 ps-3 pe-3">
                                    <h3 class="fw-bold"><?= Yii::t('frontend', '6 yil') ?></h3>
                                    <p class="fw-medium"><?= Yii::t('frontend', 'Biz sug‘urta sohasida faoliyat yuritib kelamiz') ?></p>
                                </div>
                                <div class="p-2 ps-3 pe-2">
                                    <h3 class="fw-bold"><?= Yii::t('frontend', '50+') ?></h3>
                                    <p class="fw-medium">
                                        <?= Yii::t('frontend', 'tajribali mutaxassislardan iborat jamoa sizga yordam bermoqda!') ?>
                                    </p>
                                </div>
                            </div>
                            <div class="statistics-users d-flex justify-content-center justify-content-xl-end mt-4">
                                <div class="users-description p-3 d-flex align-items-center justify-content-center">
                                    <div class="user-image me-4">
                                        <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/users.svg" alt="">
                                    </div>
                                    <div class="user-text">
                                        <h2 class="text-light fw-bold"><?= Yii::t('frontend', '30 000+ Polislar') ?></h2>
                                        <p class="text-light fw-medium"><?= Yii::t('frontend', 'Har oy WebPolis orqali olinadi') ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="reference">
        <div class="container-lg container-fluid d-flex align-items-center justify-content-center">
            <div class="reference-in position-relative">
                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/circle-top.svg"
                     class="position-absolute accordion-image z-n1" alt="">

                <div class="header-text-in ">
                    <h6 class="header-title fw-bold text-center "><?= Yii::t('frontend', 'Keng tarqalgan Savollar & Javoblar') ?></h6>
                </div>

                <div class="value__accordion">
                    <div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
                        <header class="value__accordion-header d-flex align-items-center justify-content-between">
                            <h3 class="value__accordion-title fw-bold">
                                <?= Yii::t('frontend', ' OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sug\'urta qilish) nima?') ?>
                            </h3>
                            <div class="value__accordion-arrow ms-3">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
                            </div>
                        </header>

                        <div class="value__accordion-content">
                            <p class="value__accordion-description fw-normal pt-3">
                                <?= Yii::t('frontend', 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta
                                qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini
                                yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan
                                himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport
                                vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi
                                transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida
                                uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini
                                qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining
                                javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va
                                jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.') ?>
                            </p>
                        </div>
                    </div>

                    <div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
                        <header class="value__accordion-header d-flex align-items-center justify-content-between">
                            <h3 class="value__accordion-title fw-bold">
                                <?= Yii::t('frontend', 'KASKO qanday ishlaydi ?') ?>
                            </h3>
                            <div class="value__accordion-arrow ms-3">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
                            </div>
                        </header>

                        <div class="value__accordion-content">
                            <p class="value__accordion-description fw-normal pt-3">
                                <?= Yii::t('frontend', 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta
                                qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini
                                yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan
                                himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport
                                vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi
                                transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida
                                uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini
                                qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining
                                javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va
                                jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.') ?>
                            </p>
                        </div>
                    </div>

                    <div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
                        <header class="value__accordion-header d-flex align-items-center justify-content-between">
                            <h3 class="value__accordion-title fw-bold">
                                <?= Yii::t('frontend', 'Mijoz uchun sug‘urta shartnomasini tuzishdan qanday foyda bor?') ?>
                            </h3>
                            <div class="value__accordion-arrow ms-3">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
                            </div>
                        </header>

                        <div class="value__accordion-content">
                            <p class="value__accordion-description fw-normal pt-3">
                                <?= Yii::t('frontend', 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta
                                qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini
                                yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan
                                himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport
                                vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi
                                transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida
                                uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini
                                qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining
                                javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va
                                jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.') ?>
                            </p>
                        </div>
                    </div>

                    <div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
                        <header class="value__accordion-header d-flex align-items-center justify-content-between">
                            <h3 class="value__accordion-title fw-bold">
                                <?= Yii::t('frontend', '“Sug‘urta summasi” va “sug‘urta qiymati” nima ?') ?>
                            </h3>
                            <div class="value__accordion-arrow ms-3">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
                            </div>
                        </header>

                        <div class="value__accordion-content">
                            <p class="value__accordion-description fw-normal pt-3">
                                <?= Yii::t('frontend', 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta
                                qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini
                                yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan
                                himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport
                                vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi
                                transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida
                                uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini
                                qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining
                                javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va
                                jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.') ?>
                            </p>
                        </div>
                    </div>


                    <div class="value__accordion-item mb-4 pe-lg-5 ps-lg-5 p-4">
                        <header class="value__accordion-header d-flex align-items-center justify-content-between">
                            <h3 class="value__accordion-title fw-bold">
                                <?= Yii::t('frontend', 'Menga polis kelmadi. Nima qilishim kerak?') ?>
                            </h3>
                            <div class="value__accordion-arrow ms-3">
                                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/arrow-up.svg" alt="">
                            </div>
                        </header>

                        <div class="value__accordion-content">
                            <p class="value__accordion-description fw-normal pt-3">
                                <?= Yii::t('frontend', 'OSAGO (transport vositalari egalarining fuqarolik javobgarligini majburiy sugʻurta
                                qilish) — koʻpchilik mamlakatlarda fuqarolarning manfaatlarini va mol-mulkini
                                yoʻl-transport hodisalari oqibatida yuzaga kelishi mumkin boʻlgan yoʻqotishlardan
                                himoya qilish uchun qonun bilan belgilangan majburiy sugʻurta turi. Avtotransport
                                vositasining fuqarolik javobgarligini majburiy sug‘urta qilishning asosiy maqsadi
                                transport vositasining egasi aybdor bo‘lgan yo‘l-transport hodisasi natijasida
                                uchinchi shaxslarning sog‘lig‘i yoki hayotiga yetkazilgan moddiy zararning o‘rnini
                                qoplash va zararni qoplashdan iborat. Odatda, avtotransport vositalarining
                                javobgarligi majburiy sug\'urtasi davolanish, transport vositalarini ta\'mirlash va
                                jabrlanuvchiga etkazilgan zararni qoplash xarajatlarini qoplaydi.') ?>
                            </p>
                        </div>
                    </div>
                </div>

                <img src="<?= Yii::getAlias('@web') ?>/themes/v1/assets/image/circle-bottom.svg"
                     class="position-absolute accordion-bottom z-n1" alt="">
            </div>
        </div>
    </section>

<?php //if (!empty($model->body)): ?>
    <!--====================| WEBPOLIS APP |====================-->
    <!--    <section class="litro-app py-5 mt-lg-5 mt-md-4 mt-0">-->
    <!--        <div class="container">-->
    <!--            <div class="row row-gap-5">-->
    <!--                <div class="col-12 col-xl-5 col-lg-6">-->
    <!--                    <div class="d-flex flex-column justify-content-center h-100">-->
    <!--                        <h4 class="text-center text-lg-start text-secondary display-5 fw-bold">-->
    <!--                            --><?php //= Yii::t('frontend', 'О проекте') ?>
    <!--                        </h4>-->
    <!--                        <div class="text-center text-lg-start fs-7 text-secondary fw-normal mt-4">-->
    <!--                            --><?php //print ($model->body); ?>
    <!--                        </div>-->
    <!--                    </div>-->
    <!--                </div>-->
    <!--                <div class="col-xl-2 d-none d-xl-block"></div>-->
    <!--                <div class="col-12 col-xl-5 col-lg-6">-->
    <!--                    <div class="d-flex">-->
    <!--                        <img class="w-100 h-100 rounded-3 object-fit-contain" style="object-position: center;"-->
    <!--                             src="--><?php //= $model->image; ?><!--" alt="--><?php //= $model->name; ?><!--">-->
    <!--                    </div>-->
    <!--                </div>-->
    <!--            </div>-->
    <!--        </div>-->
    <!--    </section>-->
<?php //endif; ?>