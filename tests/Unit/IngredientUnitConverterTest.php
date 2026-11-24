<?php

namespace Tests\Unit;

use App\Support\IngredientUnitConverter;
use PHPUnit\Framework\TestCase;

class IngredientUnitConverterTest extends TestCase
{
    public function test_it_converts_purchase_units_to_recipe_base_units(): void
    {
        $this->assertSame('g', IngredientUnitConverter::baseUnit('kg'));
        $this->assertSame(5000.0, IngredientUnitConverter::toBase(5, 'kg'));
        $this->assertSame(4.982, IngredientUnitConverter::fromBase(4982, 'kg'));

        $this->assertSame('ml', IngredientUnitConverter::baseUnit('liter'));
        $this->assertSame(20000.0, IngredientUnitConverter::toBase(20, 'liter'));
    }

    public function test_it_normalizes_csv_unit_aliases(): void
    {
        $this->assertSame('kg', IngredientUnitConverter::normalize('kilogram'));
        $this->assertSame('liter', IngredientUnitConverter::normalize('L'));
        $this->assertSame('g', IngredientUnitConverter::normalize('grams'));
        $this->assertNull(IngredientUnitConverter::normalize('oz'));
    }
}
