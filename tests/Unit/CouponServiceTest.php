<?php

namespace Tests\Unit;

use App\Models\Coupon;
use App\Services\Coupon\CouponService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CouponServiceTest extends TestCase
{
    private CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponService = new CouponService();
    }

    public function test_percentage_discount_is_calculated_correctly(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            100
        );

        $this->assertSame(10.00, $discount);
    }

    public function test_fixed_discount_does_not_exceed_subtotal(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'fixed',
            'discount_value' => 500,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            200
        );

        $this->assertSame(200.00, $discount);
    }

    public function test_maximum_discount_limit_is_respected(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'maximum_discount_amount' => 50,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            500
        );

        $this->assertSame(50.00, $discount);
    }

    public function test_free_shipping_only_coupon_has_no_product_discount(): void
    {
        $coupon = new Coupon([
            'is_free_shipping' => true,
            'discount_type' => null,
            'discount_value' => 0,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            500
        );

        $this->assertSame(0.00, $discount);
    }

    public function test_negative_subtotal_returns_zero_discount(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            -100
        );

        $this->assertSame(0.00, $discount);
    }

    public function test_unsupported_discount_type_throws_exception(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'unsupported',
            'discount_value' => 10,
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->couponService->calculateDiscount(
            $coupon,
            100
        );
    }

    public function test_zero_percentage_discount_returns_zero(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 0,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            100
        );

        $this->assertSame(0.00, $discount);
    }

    public function test_one_hundred_percent_discount_equals_subtotal(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 100,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            100
        );

        $this->assertSame(100.00, $discount);
    }

    public function test_percentage_discount_is_rounded_to_two_decimal_places(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            100.06
        );

        $this->assertSame(10.01, $discount);
    }

    public function test_zero_subtotal_returns_zero_discount(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'fixed',
            'discount_value' => 50,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            0
        );

        $this->assertSame(0.00, $discount);
    }

    public function test_negative_discount_value_returns_zero(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => -10,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            100
        );

        $this->assertSame(0.00, $discount);
    }

    public function test_maximum_discount_boundary_is_respected(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'maximum_discount_amount' => 50,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            500
        );

        $this->assertSame(50.00, $discount);
    }

    public function test_large_subtotal_percentage_discount_is_calculated_correctly(): void
    {
        $coupon = new Coupon([
            'discount_type' => 'percentage',
            'discount_value' => 10,
        ]);

        $discount = $this->couponService->calculateDiscount(
            $coupon,
            1000000
        );

        $this->assertSame(100000.00, $discount);
    }
}