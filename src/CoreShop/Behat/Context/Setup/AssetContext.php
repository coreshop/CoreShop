<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use Pimcore\Model\Asset;
use Webmozart\Assert\Assert;

final class AssetContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
    ) {
    }

    #[Given('/^the site has an asset "([^"]+)"$/')]
    public function theSiteHasAnAsset(string $filename): void
    {
        $asset = Asset::create(1, [
            'filename' => $filename,
            'data' => 'behat',
        ]);

        $this->sharedStorage->set('asset', $asset);
    }

    /**
     * A real PNG image (a coloured rectangle) in the root folder, so that Pimcore can create its
     * thumbnails. The colour is derived from the file name: different images differ in content.
     */
    #[Given('/^the site has an image asset "([^"]+\.png)"$/')]
    public function theSiteHasAnImageAsset(string $filename): void
    {
        $this->sharedStorage->set('asset', $this->createImage($filename));
    }

    /**
     * The images of the product (comma separated file names of the root folder, in this order);
     * missing images are created like `the site has an image asset`.
     */
    #[Given('/^the (product "[^"]+") has the images "([^"]+)"$/')]
    #[Given('/^the (product) has the images "([^"]+)"$/')]
    public function theProductHasTheImages(ProductInterface $product, string $filenames): void
    {
        $images = [];

        foreach (array_map('trim', explode(',', $filenames)) as $filename) {
            $image = Asset\Image::getByPath('/' . $filename);
            $images[] = $image instanceof Asset\Image ? $image : $this->createImage($filename);
        }

        $product->setImages($images);
        $product->save();
    }

    private function createImage(string $filename): Asset\Image
    {
        $hash = md5($filename);
        $image = imagecreatetruecolor(320, 240);
        Assert::notFalse($image);
        $color = imagecolorallocate($image, hexdec(substr($hash, 0, 2)), hexdec(substr($hash, 2, 2)), hexdec(substr($hash, 4, 2)));
        Assert::notFalse($color);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagepng($image);
        $data = (string) ob_get_clean();

        $asset = Asset::create(1, [
            'filename' => $filename,
            'data' => $data,
        ]);

        Assert::isInstanceOf($asset, Asset\Image::class);

        return $asset;
    }
}
