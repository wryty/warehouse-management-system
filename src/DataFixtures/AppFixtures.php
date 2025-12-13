<?php

namespace App\DataFixtures;

use App\Entity\Location;
use App\Entity\Product;
use App\Entity\Stock;
use App\Entity\Warehouse;
use App\Entity\PickingOrder;
use App\Entity\PickingOrderItem;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('ru_RU');

        // Явно задаём русские значения (чтобы не ловить латиницу и странные символы)
        $colors = ['желтый', 'синий', 'черный', 'серый', 'белый', 'зеленый', 'красный', 'фиолетовый', 'оливковый', 'серебро'];
        $brands = [
            'ООО Компания АсбоцементПив',
            'ОАО ТрансНефть',
            'ЗАО МетизЭлектроРыбПром',
            'ПАО ОрионМор',
            'ЗАО АлмазIT',
            'ОАО Урал',
            'ООО Юпитер',
            'АО ГлавСтройДизайнСбыт',
        ];

        /**
         * ======================
         * 1. Склады
         * ======================
         */
        $warehouses = [];
        for ($i = 1; $i <= 2; $i++) {
            $wh = new Warehouse();
            $wh->setName("Склад №$i");
            $wh->setCode("WH-$i");
            $wh->setAddress($faker->address());

            $manager->persist($wh);
            $warehouses[] = $wh;
        }

        /**
         * ======================
         * 2. Товары
         * ======================
         */
        $products = [];
        for ($i = 1; $i <= 25; $i++) {
            $product = new Product();
            $product->setSku('SKU-' . str_pad((string)$i, 4, '0', STR_PAD_LEFT));
            $product->setName($faker->words(3, true));

            // ВАЖНО: attributes — именно массив, не строка
            $product->setAttributes([
                'бренд' => $faker->randomElement($brands),
                'цвет'  => $faker->randomElement($colors),
            ]);

            $manager->persist($product);
            $products[] = $product;
        }

        /**
         * ======================
         * 3. Локации + остатки
         * ======================
         */
        foreach ($warehouses as $wh) {
            foreach (['A', 'B', 'C'] as $zone) {
                for ($row = 1; $row <= 3; $row++) {
                    for ($rack = 1; $rack <= 4; $rack++) {

                        $location = new Location();
                        $location->setWarehouse($wh);
                        $location->setZone($zone);
                        $location->setRowCode((string)$row);
                        $location->setRack((string)$rack);

                        if ($faker->boolean(50)) {
                            $location->setCell((string)$faker->numberBetween(1, 20));
                        }

                        $manager->persist($location);

                        $stocksCount = $faker->numberBetween(0, 2);
                        for ($s = 0; $s < $stocksCount; $s++) {
                            $stock = new Stock();
                            $stock->setLocation($location);
                            $stock->setProduct($faker->randomElement($products));
                            $stock->setQuantity($faker->numberBetween(1, 40));
                            $stock->setLotNumber((string)$faker->numberBetween(100000, 999999));

                            if ($faker->boolean(40)) {
                                $stock->setExpirationDate(
                                    \DateTimeImmutable::createFromMutable(
                                        $faker->dateTimeBetween('now', '+180 days')
                                    )
                                );
                            }

                            $manager->persist($stock);
                        }
                    }
                }
            }
        }

        /**
         * ======================
         * 4. Заказы на сбор (NEW)
         * ======================
         */
        for ($o = 1; $o <= 5; $o++) {
            $order = new PickingOrder();
            $order->setStatus(PickingOrder::STATUS_NEW);

            $itemsCount = $faker->numberBetween(1, 3);
            for ($i = 0; $i < $itemsCount; $i++) {
                $item = new PickingOrderItem();
                $item->setProduct($faker->randomElement($products));
                $item->setQuantity($faker->numberBetween(1, 10));

                $order->addItem($item);
            }

            $manager->persist($order);
        }

        $manager->flush();
    }
}