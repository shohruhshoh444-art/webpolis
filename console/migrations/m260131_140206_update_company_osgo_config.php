<?php

use backend\modules\policy\models\Company;
use yii\db\Migration;

/**
 * Kompaniyalar uchun yangi osgo_config formatini qo'llash
 *
 * Territory IDs (handbook_fond_region.territory_id):
 * 1  - г.Ташкент (01)
 * 2  - Ташкентская область (10-19)
 * 3  - Андижанская область (60-69)
 * 4  - Бухарская область (80-84)
 * 5  - Джизакская область (25-29)
 * 6  - Кашкадарьинская область (70-74)
 * 7  - Республика Каракалпакстан (95-99)
 * 8  - Навоийская область (85-89)
 * 9  - Наманганская область (50-59)
 * 10 - Самаркандская область (30-39)
 * 11 - Сырдарьинская область (20-24)
 * 12 - Сурхандарьинская область (75-79)
 * 13 - Ферганская область (40-49)
 * 14 - Хорезмская область (90-94)
 *
 * Driver limit types:
 * - "limited" = DRIVER_LIMITED (1) = Oddiy polis (haydovchi cheklangan, 5 tagacha)
 * - "unlimited" = DRIVER_UNLIMITED (0) = VIP polis (haydovchi cheklanmagan)
 */
class m260131_140206_update_company_osgo_config extends Migration
{
    // Barcha territory IDlar
    private $allTerritories = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];

    // Viloyatlar guruhi (Toshkent va Qoraqalpog'istondan tashqari)
    private $otherRegions = [3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 14];

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

        // ============================================
        // ALSKOM (ID: 5)
        // ============================================
        // Oddiy: Toshkent shahar - yo'q, Toshkent viloyat - 1, Qoraqalpog'iston - 1, Qolganlar - 2
        // VIP: Toshkent shahar - yo'q, Toshkent viloyat - 2, Qoraqalpog'iston - 1, Qolganlar - 2
        $alskom = [
            1  => ['limited' => false, 'unlimited' => false],           // Toshkent shahar
            2  => ['limited' => 1, 'unlimited' => 2],                   // Toshkent viloyat
            7  => ['limited' => 1, 'unlimited' => 1],                   // Qoraqalpog'iston
//            9  => ['limited' => 1, 'unlimited' => 1],                   // Namangan
        ];
        foreach ($this->otherRegions as $t) {
            if (!isset($alskom[$t])) {
                $alskom[$t] = ['limited' => false, 'unlimited' => false];
            }
        }
        $this->updateCompanyConfig(Company::COMPANY_ALSKOM, $alskom);

        // ============================================
        // GROSS (ID: 7)
        // ============================================
        // Oddiy: Hech qayerda
        // VIP: Faqat viloyatlarda
        $gross = [
            1  => ['limited' => false, 'unlimited' => false],           // Toshkent shahar
            2  => ['limited' => false, 'unlimited' => false],                   // Toshkent viloyat
            7  => ['limited' => false, 'unlimited' => false],                   // Qoraqalpog'iston
        ];
        foreach ($this->allTerritories as $t) {
            $gross[$t] = ['limited' => false, 'unlimited' => 1];
        }
        $this->updateCompanyConfig(Company::COMPANY_GROSS, $gross);

        // ============================================
        // NEO Insurance (ID: 2)
        // ============================================
        // Oddiy: Toshkent shahar/viloyat - yo'q, Qoraqalpog'iston - yo'q, Qolganlar - 1
        // VIP: Toshkent shahar - 2, Toshkent viloyat - 3, Qoraqalpog'iston - yo'q, Qolganlar - yo'q
        $neo = [
            1  => ['limited' => false, 'unlimited' => 1],               // Toshkent shahar
            2  => ['limited' => false, 'unlimited' => 1],               // Toshkent viloyat
            7  => ['limited' => false, 'unlimited' => false],           // Qoraqalpog'iston
        ];
        foreach ($this->otherRegions as $t) {
            if (!isset($neo[$t])) {
                $neo[$t] = ['limited' => false, 'unlimited' => false];
            }
        }
        $this->updateCompanyConfig(Company::COMPANY_NEO, $neo);

        // ============================================
        // MY Insurance (ID: 6) - Hozircha ishlamaydi
        // ============================================
        // Oddiy: Toshkent shahar/viloyat - yo'q, Qoraqalpog'iston - yo'q, Qolganlar - 1
        // VIP: Toshkent shahar - 2, Toshkent viloyat - 3, Qoraqalpog'iston - yo'q, Qolganlar - yo'q
        $myI = [
            1  => ['limited' => false, 'unlimited' => false],               // Toshkent shahar
            2  => ['limited' => false, 'unlimited' => false],               // Toshkent viloyat
            7  => ['limited' => 1, 'unlimited' => 1],           // Qoraqalpog'iston
        ];
        foreach ($this->allTerritories as $t) {
            $sqb[$t] = ['limited' => 1, 'unlimited' => 1];
        }
        $this->updateCompanyConfig(Company::COMPANY_MY, $myI);

        // ============================================
        // Kafolat (ID: 3) - Default
        // ============================================
        // Oddiy: Toshkent shahar/viloyat - yo'q, Qoraqalpog'iston - yo'q, Qolganlar - 1
        // VIP: Toshkent shahar - 2, Toshkent viloyat - 3, Qoraqalpog'iston - yo'q, Qolganlar - yo'q
        $kafolat = [
            1  => ['limited' => false, 'unlimited' => false],               // Toshkent shahar
            2  => ['limited' => false, 'unlimited' => false],               // Toshkent viloyat
            7  => ['limited' => 10, 'unlimited' => 10],           // Qoraqalpog'iston
        ];
        foreach ($this->allTerritories as $t) {
            $kafolat[$t] = ['limited' => 10, 'unlimited' => 10];
        }
        $this->updateCompanyConfig(Company::COMPANY_KAFOLAT, $kafolat);

        // ============================================
        // Euroasia (ID: 15) - Default
        // ============================================
        // Oddiy: Toshkent shahar/viloyat - bor, Qoraqalpog'iston - yo'q, Qolganlar - yo'q
        // VIP: Toshkent shahar - 2, Toshkent viloyat - 3, Qoraqalpog'iston - yo'q, Qolganlar - yo'q
        $euroasia = [
            1  => ['limited' => 1, 'unlimited' => 2],               // Toshkent shahar
            2  => ['limited' => 1, 'unlimited' => 3],               // Toshkent viloyat
            7  => ['limited' => false, 'unlimited' => false],           // Qoraqalpog'iston
        ];
        foreach ($this->allTerritories as $t) {
            $euroasia[$t] = ['limited' => false, 'unlimited' => false];
        }
        $this->updateCompanyConfig(Company::COMPANY_EUROASIA, $euroasia);

        // ============================================
        // Qolgan kompaniyalar uchun default config
        // ============================================
        $default = [];
        foreach ($this->allTerritories as $t) {
            $default[$t] = ['limited' => 10, 'unlimited' => 10];
        }
        $defaultJson = json_encode($this->buildFullConfig($default), JSON_UNESCAPED_UNICODE);

    }

    /**
     * Kompaniya configini yangilash
     */
    private function updateCompanyConfig($companyId, $shortConfig)
    {
        $fullConfig = $this->buildFullConfig($shortConfig);
        $json = json_encode($fullConfig, JSON_UNESCAPED_UNICODE);

        $this->update('{{%company}}', ['osgo_config' => $json], ['id' => $companyId]);
    }

    /**
     * Qisqa formatdan to'liq formatga o'tkazish
     *
     * Kirish: [1 => ['limited' => 1, 'unlimited' => 2], ...]
     * Chiqish: [1 => ['limited' => ['enabled' => true, 'weight' => 1], 'unlimited' => ['enabled' => true, 'weight' => 2]], ...]
     */
    private function buildFullConfig($shortConfig)
    {
        $full = [];

        foreach ($this->allTerritories as $territoryId) {
            $config = $shortConfig[$territoryId] ?? ['limited' => false, 'unlimited' => false];

            $full[$territoryId] = [
                'limited' => [
                    'enabled' => $config['limited'] !== false,
                    'weight' => $config['limited'] !== false ? (int)$config['limited'] : 999,
                ],
                'unlimited' => [
                    'enabled' => $config['unlimited'] !== false,
                    'weight' => $config['unlimited'] !== false ? (int)$config['unlimited'] : 999,
                ],
            ];
        }

        return $full;
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m260131_140206_update_company_osgo_config cannot be reverted.\n";

        return false;
    }

}
