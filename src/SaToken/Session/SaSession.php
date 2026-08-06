<?php

namespace SaToken\Session;

use SaToken\Application\SaSetValueInterface;
use SaToken\Listener\SaTokenEventCenter;
use SaToken\SaManager;
use SaToken\Util\SaFoxUtil;

/**
 * Sa-Token 会话模型
 *
 * <p> 为一个账号（或一个 token）的登录会话记录数据，可存放任意键值对 </p>
 *
 * @author click33
 * @since 1.10.0
 */
class SaSession implements SaSetValueInterface
{
    /** 账号信息 */
    public const string USER = 'USER';

    /** 角色列表 */
    public const string ROLE_LIST = 'ROLE_LIST';

    /** 权限列表 */
    public const string PERMISSION_LIST = 'PERMISSION_LIST';

    public ?string $id = null;
    public ?string $type = null;
    public ?string $loginType = null;
    public mixed $loginId = null;
    public ?string $token = null;
    public int $historyTerminalCount = 0;
    public int $createTime;
    public array $dataMap = [];
    public array $terminalList = [];

    // ----------------------- 构建相关 -----------------------

    public function __construct(?string $id = null)
    {
        if ($id !== null) {
            $this->id = $id;
            $this->createTime = (int)(microtime(true) * 1000);
        }
        // $$ 发布事件
        if ($id !== null) {
            SaTokenEventCenter::doCreateSession($id);
        }
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(?string $id): static
    {
        $this->id = $id;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getLoginType(): ?string
    {
        return $this->loginType;
    }

    public function setLoginType(?string $loginType): static
    {
        $this->loginType = $loginType;
        return $this;
    }

    public function getLoginId(): mixed
    {
        return $this->loginId;
    }

    public function setLoginId(mixed $loginId): static
    {
        $this->loginId = $loginId;
        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): static
    {
        $this->token = $token;
        return $this;
    }

    public function getCreateTime(): int
    {
        return $this->createTime;
    }

    public function setCreateTime(int $createTime): static
    {
        $this->createTime = $createTime;
        return $this;
    }

    // ----------------------- SaTerminalInfo 相关 -----------------------

    public function setTerminalList(array $terminalList): static
    {
        $this->terminalList = $terminalList;
        return $this;
    }

    public function getTerminalList(): array
    {
        return $this->terminalList;
    }

    public function terminalListCopy(): array
    {
        return array_values($this->terminalList);
    }

    /**
     * 根据设备类型获取终端信息列表（deviceType 为 null 时返回全部）
     */
    public function getTerminalListByDeviceType(?string $deviceType): array
    {
        if ($deviceType === null) {
            return $this->terminalListCopy();
        }
        $newList = [];
        foreach ($this->terminalListCopy() as $terminal) {
            if (SaFoxUtil::equals($terminal->getDeviceType(), $deviceType)) {
                $newList[] = $terminal;
            }
        }
        return $newList;
    }

    /**
     * 根据设备类型获取 token 值列表
     */
    public function getTokenValueListByDeviceType(?string $deviceType): array
    {
        $tokenValueList = [];
        foreach ($this->getTerminalListByDeviceType($deviceType) as $terminal) {
            $tokenValueList[] = $terminal->getTokenValue();
        }
        return $tokenValueList;
    }

    /**
     * 根据 token 值获取终端信息
     */
    public function getTerminal(?string $tokenValue): ?SaTerminalInfo
    {
        foreach ($this->terminalListCopy() as $terminal) {
            if (SaFoxUtil::equals($terminal->getTokenValue(), $tokenValue)) {
                return $terminal;
            }
        }
        return null;
    }

    /**
     * 新增终端信息
     */
    public function addTerminal(SaTerminalInfo $terminalInfo): void
    {
        // 根据 tokenValue 值查重，如果存在旧的，则先删除
        $oldTerminal = $this->getTerminal($terminalInfo->getTokenValue());
        if ($oldTerminal !== null) {
            foreach ($this->terminalList as $key => $terminal) {
                if ($terminal === $oldTerminal) {
                    unset($this->terminalList[$key]);
                }
            }
        }
        // 然后添加新的
        $this->historyTerminalCount++;
        $terminalInfo->setIndex($this->historyTerminalCount);
        $this->terminalList[] = $terminalInfo;
        $this->update();
    }

    /**
     * 移除终端信息
     */
    public function removeTerminal(?string $tokenValue): void
    {
        $terminalInfo = $this->getTerminal($tokenValue);
        if ($terminalInfo === null) {
            return;
        }
        foreach ($this->terminalList as $key => $terminal) {
            if ($terminal === $terminalInfo) {
                unset($this->terminalList[$key]);
                $this->update();
                return;
            }
        }
    }

    public function getHistoryTerminalCount(): int
    {
        return $this->historyTerminalCount;
    }

    public function setHistoryTerminalCount(int $historyTerminalCount): static
    {
        $this->historyTerminalCount = $historyTerminalCount;
        return $this;
    }

    /**
     * 遍历终端列表
     */
    public function forEachTerminalList(callable $function): void
    {
        foreach ($this->terminalListCopy() as $terminalInfo) {
            $function($this, $terminalInfo);
        }
    }

    /**
     * 判断此设备 id 是否为信任设备
     */
    public function isTrustDeviceId(?string $deviceId): bool
    {
        if (SaFoxUtil::isEmpty($deviceId)) {
            return false;
        }
        foreach ($this->terminalListCopy() as $terminal) {
            if (SaFoxUtil::equals($terminal->getDeviceId(), $deviceId)) {
                return true;
            }
        }
        return false;
    }

    // ----------------------- 一些操作 -----------------------

    /**
     * 在数据库中更新此会话
     */
    public function update(): void
    {
        SaManager::getSaTokenDao()->updateSession($this);
    }

    /**
     * 注销此会话（从持久库删除）
     */
    public function logout(): void
    {
        SaManager::getSaTokenDao()->deleteSession((string)$this->id);
        // $$ 发布事件
        SaTokenEventCenter::doLogoutSession((string)$this->id);
    }

    /**
     * 当 Session 上的终端数量为零时，注销会话
     */
    public function logoutByTerminalCountToZero(): void
    {
        if (empty($this->terminalList)) {
            $this->logout();
        }
    }

    /**
     * 获取此会话的剩余存活时间（单位：秒）
     */
    public function timeout(): int
    {
        return SaManager::getSaTokenDao()->getSessionTimeout((string)$this->id);
    }

    /**
     * 修改此会话的剩余存活时间（单位：秒）
     */
    public function updateTimeout(int $timeout): void
    {
        SaManager::getSaTokenDao()->updateSessionTimeout((string)$this->id, $timeout);
    }

    /**
     * 修改此会话的剩余存活时间（如果当前存活时间小于指定值）
     */
    public function updateMinTimeout(int $minTimeout): void
    {
        $min = $this->trans($minTimeout);
        $curr = $this->trans($this->timeout());
        if ($curr < $min) {
            $this->updateTimeout($minTimeout);
        }
    }

    /**
     * 修改此会话的剩余存活时间（如果当前存活时间大于指定值）
     */
    public function updateMaxTimeout(int $maxTimeout): void
    {
        $max = $this->trans($maxTimeout);
        $curr = $this->trans($this->timeout());
        if ($curr > $max) {
            $this->updateTimeout($maxTimeout);
        }
    }

    /**
     * 转换 -1 为最大值
     */
    protected function trans(int $value): int
    {
        return $value === \SaToken\Dao\SaTokenDao::NEVER_EXPIRE ? PHP_INT_MAX : $value;
    }

    // ----------------------- 存取值 -----------------------

    public function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->dataMap) ? $this->dataMap[$key] : $default;
    }

    public function set(string $key, mixed $value): mixed
    {
        $this->dataMap[$key] = $value;
        $this->update();
        return $this;
    }

    public function setByNull(string $key, mixed $value): mixed
    {
        if (!$this->has($key)) {
            $this->dataMap[$key] = $value;
            $this->update();
        }
        return $this;
    }

    public function delete(string $key): mixed
    {
        unset($this->dataMap[$key]);
        $this->update();
        return $this;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->dataMap);
    }

    // ----------------------- 其它方法 -----------------------

    /**
     * 返回所有键
     */
    public function keys(): array
    {
        return array_keys($this->dataMap);
    }

    /**
     * 清空数据
     */
    public function clear(): void
    {
        $this->dataMap = [];
        $this->update();
    }

    public function getDataMap(): array
    {
        return $this->dataMap;
    }

    public function setDataMap(array $dataMap): static
    {
        $this->dataMap = $dataMap;
        return $this;
    }

    /**
     * 刷新数据
     */
    public function refreshDataMap(array $dataMap): static
    {
        $this->dataMap = [];
        foreach ($dataMap as $key => $value) {
            $this->dataMap[$key] = $value;
        }
        $this->update();
        return $this;
    }
}
