<?php

namespace backend\modules\handbook\models;

/**
 * ============================================
 * YANGI osgo_config JSON STRUKTURASI
 * ============================================
 *
 * Har bir territory_id uchun alohida sozlash:
 * - "enabled": true/false - bu viloyatda ishlaydi yoki yo'q
 * - "weight": number - prioritet (kichik = yuqori prioritet)
 *
 * Ikkita rejim: "unlimited" (oddiy) va "limited" (VIP/driver limit cheklangan)
 */

/*
YANGI JSON FORMAT NAMUNASI (company.osgo_config fieldiga saqlash):

{
    "1": {
        "unlimited": {"enabled": true, "weight": 1},
        "limited": {"enabled": true, "weight": 2}
    },
    "2": {
        "unlimited": {"enabled": true, "weight": 1},
        "limited": {"enabled": true, "weight": 2}
    },
    "3": {
        "unlimited": {"enabled": true, "weight": 2},
        "limited": {"enabled": true, "weight": 2}
    }
}

Izoh:
- "1", "2", "3" ... - territory_id (handbook_fond_region.territory_id)
- "unlimited" - DRIVER_UNLIMITED (oddiy polis)
- "limited" - DRIVER_LIMITED (VIP polis, haydovchi cheklangan)
- "enabled": true/false - bu kompaniya shu viloyatda ishlaydi yoki yo'q
- "weight": 1,2,3... - prioritet tartibi (1 = eng birinchi, 2 = ikkinchi, ...)
*/

// ============================================
// TERRITORY ID KONSTANTALARI (handbook_fond_region.territory_id dan)
// ============================================

class Territory
{
    const TASHKENT_CITY = 1;           // г.Ташкент (01)
    const TASHKENT_REGION = 2;         // Ташкентская область (10-19)
    const ANDIJAN = 3;                 // Андижанская область (60-69)
    const BUKHARA = 4;                 // Бухарская область (80-84)
    const JIZZAKH = 5;                 // Джизакская область (25-29)
    const KASHKADARYA = 6;             // Кашкадарьинская область (70-74)
    const KARAKALPAKSTAN = 7;          // Республика Каракалпакстан (95-99)
    const NAVOI = 8;                   // Навоийская область (85-89)
    const NAMANGAN = 9;                // Наманганская область (50-59)
    const SAMARKAND = 10;              // Самаркандская область (30-39)
    const SYRDARYA = 11;               // Сырдарьинская область (20-24)
    const SURKHANDARYA = 12;           // Сурхандарьинская область (75-79)
    const FERGANA = 13;                // Ферганская область (40-49)
    const KHOREZM = 14;                // Хорезмская область (90-94)

    const ALL_TERRITORIES = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];
}
