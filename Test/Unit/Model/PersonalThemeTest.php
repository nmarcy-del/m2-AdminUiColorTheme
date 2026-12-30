<?php

namespace Del001\AdminUiColorSwap\Test\Unit\Model;

use Del001\AdminUiColorSwap\Model\PersonalTheme;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\User\Model\User;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PersonalThemeTest extends TestCase
{
    public function testOnlyAKnownPaletteOfAnAuthorizedUserApplies(): void
    {
        self::assertSame('dark', $this->theme($this->user('dark'))->get());
        self::assertNull($this->theme($this->user('dark'), false)->get());
        foreach ([null, '', 'legacy', 'unknown'] as $preset) {
            self::assertNull($this->theme($this->user($preset))->get());
        }
        self::assertNull($this->theme(null)->get());
    }

    public function testSaveUpdatesOnlyTheSignedInUserAndCanReturnToTheGeneralTheme(): void
    {
        $user = $this->user('dark');
        $updates = [];
        $theme = $this->theme($user, true, $updates);
        $theme->save('nord-green');
        self::assertSame('nord-green', $theme->get());
        $theme->save(null);
        self::assertNull($theme->get());
        self::assertSame([
            ['admin_user', ['del001_theme_preset' => 'nord-green'], ['user_id = ?' => 7]],
            ['admin_user', ['del001_theme_preset' => null], ['user_id = ?' => 7]],
        ], $updates);
    }

    public function testInvalidPaletteIsNeverWritten(): void
    {
        $updates = [];
        try {
            $this->theme($this->user('dark'), true, $updates)->save('legacy');
            self::fail('An invalid palette was accepted');
        } catch (LocalizedException $e) {
            self::assertSame([], $updates);
        }
    }

    public function testNothingIsWrittenWithoutThePermissionOrASignedInUser(): void
    {
        $unsaved = $this->user('dark')->unsetData('user_id');
        foreach ([[$this->user('dark'), false], [null, true], [$unsaved, true]] as [$user, $allowed]) {
            foreach (['nord-green', null] as $preset) {
                $updates = [];
                try {
                    $this->theme($user, $allowed, $updates)->save($preset);
                    self::fail('An unauthorized write was accepted');
                } catch (LocalizedException $e) {
                    self::assertSame([], $updates);
                    self::assertSame($user ? 'dark' : null, $user?->getData('del001_theme_preset'));
                }
            }
        }
    }

    private function user(?string $preset): User
    {
        $user = (new ReflectionClass(User::class))->newInstanceWithoutConstructor();
        $user->setData(['user_id' => 7, 'del001_theme_preset' => $preset]);
        $user->setIdFieldName('user_id');
        return $user;
    }

    private function theme(?User $user, bool $allowed = true, array &$updates = []): PersonalTheme
    {
        $session = $this->createStub(Session::class);
        $session->method('__call')->willReturn($user);
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn($allowed);
        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('update')->willReturnCallback(static function (...$args) use (&$updates) {
            $updates[] = $args;
            return 1;
        });
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);
        return new PersonalTheme($session, $authorization, $resource);
    }
}
