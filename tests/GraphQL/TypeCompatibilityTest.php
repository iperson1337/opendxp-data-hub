<?php

/**
 * OpenDXP
 *
 * This source file is licensed under the GNU General Public License version 3 (GPLv3).
 *
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Modification Copyright (c) OpenDXP (https://www.opendxp.io)
 * @license    https://www.gnu.org/licenses/gpl-3.0.html  GNU General Public License version 3 (GPLv3)
 */

namespace OpenDxp\Bundle\DataHubBundle\Tests\GraphQL;

use FilesystemIterator;
use GraphQL\Type\Definition\Type;
use OpenDxp\Bundle\DataHubBundle\GraphQL\DataObjectType\OpenDxpObjectType;
use OpenDxp\Bundle\DataHubBundle\GraphQL\Service;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Типы бандла наследуют типы webonyx/graphql-php и пересекаются с их внутренними полями, поэтому
 * минорное обновление библиотеки может сломать загрузку классов или сборку схемы.
 */
final class TypeCompatibilityTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../src/GraphQL';

    public function testEveryGraphQlClassLoads(): void
    {
        $loaded = 0;
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::SOURCE, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $name = 'OpenDxp\\Bundle\\DataHubBundle\\GraphQL\\'
                . str_replace('/', '\\', substr($file->getPathname(), strlen(self::SOURCE) + 1, -4));
            self::assertTrue(class_exists($name) || interface_exists($name) || trait_exists($name), $name);
            $loaded++;
        }
        self::assertGreaterThan(200, $loaded);
    }

    public function testObjectTypeReturnsConfiguredFields(): void
    {
        $type = new OpenDxpObjectType($this->createMock(Service::class), 'Product', 'product');
        self::assertSame([], $type->getFields());

        $type = new OpenDxpObjectType($this->createMock(Service::class), 'Product', 'product');
        $type->config['fields'] = ['id' => Type::id()];
        self::assertSame(['id'], array_keys($type->getFields()));
        self::assertTrue($type->hasField('id'));
    }
}
