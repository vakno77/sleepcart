<?php

namespace App\View\Components;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Draws a product from above on a 160 x 200 cm bed. One SVG unit is one centimetre, so all drawings share a scale.
 */
class ProductDrawing extends Component
{
    private const BED_CENTRE = 120;

    private const BED_TOP = 20;

    public function __construct(public Product $product, public bool $dimensions = false) {}

    public function render(): View
    {
        $category = $this->product->category->slug;
        $size = $this->drawnSize();
        [$width, $height] = array_map(intval(...), explode('x', $size));

        // Pillows are sold as 50x70 but lie with the long side across the bed.
        if ($category === 'pillows') {
            [$width, $height] = [$height, $width];
        }

        $top = match ($category) {
            'pillows' => self::BED_TOP + 6,
            'duvets', 'bed-linen' => self::BED_TOP + 32,
            default => self::BED_TOP,
        };

        return view('components.product-drawing', [
            'width' => $width,
            'height' => $height,
            'left' => self::BED_CENTRE - $width / 2,
            'top' => $top,
            'hasPillow' => $category === 'bed-linen',
            'pattern' => $this->pattern($category),
        ]);
    }

    /**
     * Draw the size that fills the bed when the product has it, otherwise its largest.
     */
    private function drawnSize(): string
    {
        $sizes = $this->product->variants
            ->map(fn (ProductVariant $variant): string => $variant->size)
            ->filter(fn (string $size): bool => preg_match('/^\d+x\d+$/', $size) === 1);

        return $sizes->contains('160x200')
            ? '160x200'
            : $sizes->sortBy(fn (string $size): int => (int) array_product(explode('x', $size)))->last() ?? '160x200';
    }

    /**
     * The fabric or filling to show; products without their own drawing get the one of their category.
     */
    private function pattern(string $category): string
    {
        return match ($this->product->slug) {
            'cloud-comfort-pocket-spring-mattress' => 'springs',
            'memory-rest-foam-mattress', 'ergonomic-memory-foam-pillow', 'memory-foam-topper-5cm' => 'foam',
            'natural-latex-mattress' => 'pinholes',
            'cooling-gel-pillow' => 'gel',
            'light-summer-duvet' => 'channels',
            default => match ($category) {
                'duvets' => 'quilt',
                'pillows' => 'plain',
                'bed-linen' => 'check',
                default => 'ticking',
            },
        };
    }
}
