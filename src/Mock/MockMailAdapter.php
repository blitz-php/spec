<?php

declare(strict_types=1);

/**
 * This file is part of Blitz PHP framework - Spec.
 *
 * (c) 2026 Dimitri Sitchet Tomkeu <devcode.dst@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace BlitzPHP\Spec\Mock;

use BlitzPHP\Mail\Adapters\AbstractAdapter;
use BlitzPHP\Spec\Fakes\FakeMail;

class MockMailAdapter extends AbstractAdapter
{
    /**
     * @var array<string, mixed>
     */
    protected array $recorded = [
        'from'    => [],
        'to'      => [],
        'cc'      => [],
        'bcc'     => [],
        'subject' => '',
        'html'    => '',
        'text'    => '',
        'message' => '',
    ];

    public function setPort(int $port): static
    {
        return $this;
    }

    public function setHost(string $host): static
    {
        return $this;
    }

    public function setUsername(string $username): static
    {
        return $this;
    }

    public function setPassword(string $password): static
    {
        return $this;
    }

    public function setDebug(int $debug = 1): static
    {
        return $this;
    }

    public function setProtocol(string $protocol): static
    {
        return $this;
    }

    public function setTimeout(int $timeout): static
    {
        return $this;
    }

    public function setCharset(string $charset): static
    {
        return $this;
    }

    public function setPriority(int $priority): static
    {
        return $this;
    }

    public function setEncryption(?string $encryption): static
    {
        return $this;
    }

    public function clear(): static
    {
        $this->recorded = [
            'from'    => [],
            'to'      => [],
            'cc'      => [],
            'bcc'     => [],
            'subject' => '',
            'html'    => '',
            'text'    => '',
            'message' => '',
        ];

        return $this;
    }

    /**
     * @param array<int|string, mixed> $path
     */
    public function doAttach(array $path, string $type = '', string $encoding = self::ENCODING_BASE64, string $disposition = 'attachment'): static
    {
        return $this;
    }

    public function alt(string $content): static
    {
        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $path
     */
    public function attach(array|string $path, string $name = '', string $type = '', string $encoding = self::ENCODING_BASE64, string $disposition = 'attachment'): static
    {
        return $this;
    }

    public function attachBinary(mixed $binary, string $name, string $type = '', string $encoding = self::ENCODING_BASE64, string $disposition = 'attachment'): static
    {
        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $address
     */
    public function bcc(array|string $address, bool|string $name = '', bool $set = false): static
    {
        $this->recorded['bcc'] = array_merge($this->recorded['bcc'], (array) $address);

        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $address
     */
    public function cc(array|string $address, bool|string $name = '', bool $set = false): static
    {
        $this->recorded['cc'] = array_merge($this->recorded['cc'], (array) $address);

        return $this;
    }

    public function dkim(string $pk, string $passphrase = '', string $selector = '', string $domain = ''): static
    {
        return $this;
    }

    public function embedded(string $path, string $cid, string $name = '', string $type = '', string $encoding = self::ENCODING_BASE64, string $disposition = 'inline'): static
    {
        return $this;
    }

    public function embeddedBinary(mixed $binary, string $cid, string $name = '', string $type = '', string $encoding = self::ENCODING_BASE64, string $disposition = 'inline'): static
    {
        return $this;
    }

    public function from(string $address, string $name = ''): static
    {
        $this->recorded['from'] = [$address => $name];

        return $this;
    }

    /**
     * @param array<string, string>|string $name
     */
    public function header(array|string $name, ?string $value = null): static
    {
        return $this;
    }

    public function html(string $content): static
    {
        $this->recorded['html'] = $content;

        return $this;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function init(array $config): static
    {
        return $this;
    }

    public function lastId(): string
    {
        return '';
    }

    public function message(string $message): static
    {
        $this->recorded['message'] = $message;

        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $address
     */
    public function replyTo(array|string $address, bool|string $name = '', bool $set = false): static
    {
        return $this;
    }

    public function send(): bool
    {
        FakeMail::active()?->record($this->recorded);

        return true;
    }

    public function sign(string $cert_filename, string $key_filename, string $key_pass, string $extracerts_filename = ''): static
    {
        return $this;
    }

    public function subject(string $subject): static
    {
        $this->recorded['subject'] = $subject;

        return $this;
    }

    public function text(string $content): static
    {
        $this->recorded['text'] = $content;

        return $this;
    }

    /**
     * @param array<int|string, mixed>|string $address
     */
    public function to(array|string $address, bool|string $name = '', bool $set = false): static
    {
        $this->recorded['to'] = array_merge($this->recorded['to'], (array) $address);

        return $this;
    }
}
