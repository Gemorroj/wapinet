<?php

declare(strict_types=1);

namespace App\Tests\Service\FileContent\Android;

use ApkParser\Manifest;
use ApkParser\XmlParser;
use App\Service\FileContent\Android\Apk;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class ApkTest extends TestCase
{
    public function testReadsPackageInfoAndPermissions(): void
    {
        $apk = new Apk()->read(__DIR__.'/../../../fixtures/apk/ebhs.apk');

        self::assertSame('com.cks.EBHS', $apk['packageName']);
        self::assertSame('1.0', $apk['versionName']);
        self::assertSame(['2.2.x'], $apk['minSdkVersions']);
        self::assertSame(['INTERNET', 'CAMERA', 'BLUETOOTH', 'BLUETOOTH_ADMIN'], \array_keys($apk['permissions']));
    }

    public function testReadsIconEntries(): void
    {
        $entries = new Apk()->readIconEntries(__DIR__.'/../../../fixtures/apk/ebhs.apk');

        self::assertSame(
            ['res/drawable-ldpi/ebhs.png', 'res/drawable-mdpi/ebhs.png', 'res/drawable-hdpi/ebhs.png'],
            $entries,
        );
    }

    public function testKeepsLegacyPermissionsFromSdkTagsAndAddsModernOnes(): void
    {
        $xml = <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <manifest>
              <uses-permission name="android.permission.INTERNET"/>
              <uses-permission-sdk-23 name="android.permission.ACCESS_FINE_LOCATION"/>
              <uses-permission-sdk-m name="android.permission.POST_NOTIFICATIONS"/>
              <uses-permission name="com.example.CUSTOM_PERMISSION"/>
            </manifest>
            XML;

        $parser = $this->getMockBuilder(XmlParser::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getXmlString'])
            ->getMock();
        $parser->method('getXmlString')->willReturn($xml);

        $method = new \ReflectionMethod(Apk::class, 'permissions');
        $permissions = $method->invoke(new Apk(), new Manifest($parser));
        self::assertIsArray($permissions);

        self::assertEqualsCanonicalizing(
            ['INTERNET', 'ACCESS_FINE_LOCATION', 'POST_NOTIFICATIONS', 'CUSTOM_PERMISSION'],
            \array_keys($permissions),
        );
        self::assertSame('Allows applications to open network sockets.', $permissions['INTERNET']['description']);
        self::assertFalse($permissions['INTERNET']['flags']['danger']);
        self::assertNotNull($permissions['ACCESS_FINE_LOCATION']['description']);
        self::assertFalse($permissions['ACCESS_FINE_LOCATION']['flags']['danger']);
        self::assertTrue($permissions['ACCESS_FINE_LOCATION']['flags']['warning']);
        self::assertSame('Allows the app to post notifications.', $permissions['POST_NOTIFICATIONS']['description']);
        self::assertSame(['cost' => false, 'warning' => false, 'danger' => true], $permissions['POST_NOTIFICATIONS']['flags']);
        self::assertSame([
            'description' => null,
            'flags' => ['cost' => false, 'warning' => false, 'danger' => false],
        ], $permissions['CUSTOM_PERMISSION']);
    }
}
