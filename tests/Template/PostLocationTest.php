<?php

declare(strict_types=1);

use App\Entity\Post;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class PostLocationTest extends TestCase
{
    public static function locations(): array
    {
        return [
            'west of Greenwich' => [51.4839, -0.115048, '51.483900,-0.115048'],
            'on the equator' => [0.0, 124.123456, '0.000000,124.123456'],
            'on the prime meridian' => [51.4779276, 0.0, '51.477928,0.000000'],
            'near zero' => [-0.000001, 0.000002, '-0.000001,0.000002'],
            'no latitude' => [null, 1.0, null],
            'no longitude' => [1.0, null, null],
            'no location' => [null, null, null],
        ];
    }

    #[DataProvider('locations')]
    public function testPostLocation(?float $latitude, ?float $longitude, ?string $coordinates): void
    {
        $post = (new Post())->setLatitude($latitude)->setLongitude($longitude);
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/../../templates'));
        $twig->addFilter(new TwigFilter('trans', static fn (string $key) => $key));
        $twig->addFunction(new TwigFunction('setting', static fn () => 'km'));

        $html = $twig->render('partials/post/location.html.twig', ['post' => $post]);

        if (null === $coordinates) {
            self::assertSame('', trim($html));

            return;
        }

        self::assertStringContainsString('data-center="' . $latitude . ',' . $longitude . '"', $html);
        self::assertStringContainsString('href="geo:' . $coordinates . '"', $html);
        self::assertStringContainsString($coordinates, strip_tags($html));
    }
}
