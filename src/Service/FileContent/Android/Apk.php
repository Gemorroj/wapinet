<?php

declare(strict_types=1);

namespace App\Service\FileContent\Android;

use ApkParser\Parser;

class Apk
{
    /**
     * @var list<string>
     */
    private const array EXTRA_PERMISSION_TAGS = [
        'uses-permission-sdk-23',
        'uses-permission-sdk-m',
    ];

    /**
     * Permissions added after ApkParser's 2019 catalog.
     *
     * Names and descriptions are taken from Android's Manifest.permission
     * reference (https://developer.android.com/reference/android/Manifest.permission)
     * and AOSP core/res/AndroidManifest.xml + strings.xml. Includes dangerous
     * and special-access (appop) permissions missing from the old map.
     * Flags are our UI mapping: danger = dangerous runtime permission,
     * warning = special access or foreground/background risk.
     *
     * @var array<string, array{description: string, flags: array{cost: bool, warning: bool, danger: bool}}>
     */
    private const array PERMISSIONS = [
        'ACCEPT_HANDOVER' => [
            'description' => 'Allows the app to continue a call which was started in another app.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'ACCESS_BACKGROUND_LOCATION' => [
            'description' => 'Allows the app to access location in the background.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'ACCESS_HIDDEN_PROFILES' => [
            'description' => 'Allows the app to access hidden user profiles, such as the private space.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => false],
        ],
        'ACCESS_LOCAL_NETWORK' => [
            'description' => 'Allows the app to access devices on the local network.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'ACCESS_MEDIA_LOCATION' => [
            'description' => 'Allows the app to read the location metadata of photos and videos.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'ACCESS_NOTIFICATION_POLICY' => [
            'description' => 'Allows the app to access and modify notification policy settings.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'ACTIVITY_RECOGNITION' => [
            'description' => 'Allows the app to recognize physical activity.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'ANSWER_PHONE_CALLS' => [
            'description' => 'Allows the app to answer incoming phone calls.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'BLUETOOTH_ADVERTISE' => [
            'description' => 'Allows the app to advertise over Bluetooth.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'BLUETOOTH_CONNECT' => [
            'description' => 'Allows the app to connect to paired Bluetooth devices.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'BLUETOOTH_SCAN' => [
            'description' => 'Allows the app to discover nearby Bluetooth devices.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'BODY_SENSORS' => [
            'description' => 'Allows the app to access data from body sensors.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'BODY_SENSORS_BACKGROUND' => [
            'description' => 'Allows the app to access body sensors in the background.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'DETECT_SCREEN_CAPTURE' => [
            'description' => 'Allows the app to detect screenshots and screen recordings.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE' => [
            'description' => 'Allows the app to run a foreground service.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_CAMERA' => [
            'description' => 'Allows the app to run a foreground service that uses the camera.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_CONNECTED_DEVICE' => [
            'description' => 'Allows the app to run a foreground service for connected devices.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_DATA_SYNC' => [
            'description' => 'Allows the app to run a foreground service for data synchronization.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_HEALTH' => [
            'description' => 'Allows the app to run a foreground service for health data.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_LOCATION' => [
            'description' => 'Allows the app to run a foreground service that uses location.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_MEDIA_PLAYBACK' => [
            'description' => 'Allows the app to run a foreground service for media playback.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_MEDIA_PROCESSING' => [
            'description' => 'Allows the app to run a foreground service for media processing.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_MEDIA_PROJECTION' => [
            'description' => 'Allows the app to run a foreground service for media projection.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_MICROPHONE' => [
            'description' => 'Allows the app to run a foreground service that uses the microphone.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_PHONE_CALL' => [
            'description' => 'Allows the app to run a foreground service for phone calls.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_REMOTE_MESSAGING' => [
            'description' => 'Allows the app to run a foreground service for remote messaging.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_SPECIAL_USE' => [
            'description' => 'Allows the app to run a foreground service for a use case not covered by other types.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'FOREGROUND_SERVICE_SYSTEM_EXEMPTED' => [
            'description' => 'Allows the app to run a system-exempted foreground service.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'HIGH_SAMPLING_RATE_SENSORS' => [
            'description' => 'Allows the app to access sensors at a high sampling rate.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'INSTANT_APP_FOREGROUND_SERVICE' => [
            'description' => 'Allows an instant app to create foreground services.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'INTERACT_ACROSS_PROFILES' => [
            'description' => 'Allows the app to interact across profiles in the same profile group.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'LOADER_USAGE_STATS' => [
            'description' => 'Allows a data loader to read a package\'s access logs.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'MANAGE_EXTERNAL_STORAGE' => [
            'description' => 'Allows the app to manage all files on external storage.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'MANAGE_MEDIA' => [
            'description' => 'Allows the app to modify or delete media files without user confirmation.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'MANAGE_ONGOING_CALLS' => [
            'description' => 'Allows the app to see details about ongoing calls and control them.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'NEARBY_WIFI_DEVICES' => [
            'description' => 'Allows the app to discover and connect to nearby Wi-Fi devices.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'PACKAGE_USAGE_STATS' => [
            'description' => 'Allows the app to collect component usage statistics.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'POST_NOTIFICATIONS' => [
            'description' => 'Allows the app to post notifications.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'QUERY_ALL_PACKAGES' => [
            'description' => 'Allows the app to query all installed packages.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'RANGING' => [
            'description' => 'Allows the app to determine relative position between nearby devices.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_BASIC_PHONE_STATE' => [
            'description' => 'Allows the app to read basic phone state without accessing sensitive identifiers.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => false],
        ],
        'READ_CELL_BROADCASTS' => [
            'description' => 'Allows the app to read cell broadcast messages received by your device.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_MEDIA_AUDIO' => [
            'description' => 'Allows the app to read audio files from external storage.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_MEDIA_IMAGES' => [
            'description' => 'Allows the app to read image files from external storage.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_MEDIA_VIDEO' => [
            'description' => 'Allows the app to read video files from external storage.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_MEDIA_VISUAL_USER_SELECTED' => [
            'description' => 'Allows the app to access only the photos and videos selected by the user.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'READ_PHONE_NUMBERS' => [
            'description' => 'Allows the app to read the phone numbers of the device.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'REQUEST_INSTALL_PACKAGES' => [
            'description' => 'Allows the app to request the installation of packages.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'SCHEDULE_EXACT_ALARM' => [
            'description' => 'Allows the app to schedule exact alarms.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'TURN_SCREEN_ON' => [
            'description' => 'Allows the app to turn on the screen.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'USE_BIOMETRIC' => [
            'description' => 'Allows the app to use biometric authentication.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => false],
        ],
        'USE_EXACT_ALARM' => [
            'description' => 'Allows the app to schedule exact alarms for alarm clock or calendar functions.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'USE_FINGERPRINT' => [
            'description' => 'Allows the app to use fingerprint authentication.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => false],
        ],
        'USE_FULL_SCREEN_INTENT' => [
            'description' => 'Allows the app to use full-screen intents for notifications.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'USE_ICC_AUTH_WITH_DEVICE_IDENTIFIER' => [
            'description' => 'Allows the app to read device identifiers and use ICC-based authentication.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
        'UWB_RANGING' => [
            'description' => 'Allows the app to use ultra-wideband ranging.',
            'flags' => ['cost' => false, 'warning' => false, 'danger' => true],
        ],
        'WRITE_SYSTEM_PREFERENCES' => [
            'description' => 'Allows the app to write system settings values through the Settings app.',
            'flags' => ['cost' => false, 'warning' => true, 'danger' => false],
        ],
    ];

    /**
     * @return array{
     *     packageName: string,
     *     versionName: string,
     *     minSdkVersions: list<string>,
     *     permissions: array<string, array{description: ?string, flags: array{cost: bool, warning: bool, danger: bool}}>
     * }
     */
    public function read(string $apkPath): array
    {
        // Modern APKs reference the icon by a resource id, so the resource table has to be parsed.
        $apk = new Parser($apkPath, ['manifest_only' => false]);
        $manifest = $apk->getManifest();

        $minSdkVersions = [];
        if ($manifest->getMinSdkLevel()) {
            $versions = $manifest->getMinSdk()->__get('versions');

            if (\is_array($versions)) {
                $minSdkVersions = \array_values(\array_filter($versions, \is_string(...)));
            }
        }

        return [
            'packageName' => (string) $manifest->getPackageName(),
            'versionName' => (string) $manifest->getVersionName(),
            'minSdkVersions' => $minSdkVersions,
            'permissions' => $this->permissions($manifest),
        ];
    }

    /**
     * Icon entries referenced by the application manifest.
     *
     * @return list<string>
     */
    public function readIconEntries(string $apkPath): array
    {
        $apk = new Parser($apkPath, ['manifest_only' => false]);

        try {
            $icon = (string) $apk->getManifest()->getApplication()->getIcon();
        } catch (\Throwable) {
            return [];
        }

        if ('' === $icon) {
            return [];
        }

        if (!\str_starts_with($icon, '0x')) {
            return [$icon];
        }

        $entries = $apk->getResources($icon);

        return \is_array($entries) ? \array_values(\array_filter($entries, \is_string(...))) : [];
    }

    /**
     * @return array<string, array{description: ?string, flags: array{cost: bool, warning: bool, danger: bool}}>
     */
    private function permissions(\ApkParser\Manifest $manifest): array
    {
        /** @var \ApkParser\ManifestXmlElement $xml */
        $xml = clone $manifest->getXmlObject();

        foreach (self::EXTRA_PERMISSION_TAGS as $tag) {
            foreach ($xml->{$tag} as $permission) {
                $attributes = \get_object_vars($permission);
                $rawName = $attributes['@attributes']['name'] ?? null;

                if (\is_string($rawName) && '' !== $rawName) {
                    $xml->addChild('uses-permission')->addAttribute('name', $rawName);
                }
            }
        }

        $permissions = $xml->getPermissions();

        foreach (self::PERMISSIONS as $name => $permission) {
            if (isset($permissions[$name])) {
                $permissions[$name] = $permission;
            }
        }

        return $permissions;
    }
}
