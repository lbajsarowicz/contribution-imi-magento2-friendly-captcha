<?php

/**
 *  Copyright © iMi digital GmbH, based on work by MageSpecialist
 *  See LICENSE for license details.
 */

declare(strict_types=1);

namespace IMI\FriendlyCaptcha\Test\Unit;

use IMI\FriendlyCaptcha\Block\Frontend\FriendlyCaptcha;
use Magento\Framework\Escaper;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/Block/Frontend/FriendlyCaptcha.php';

class NewsletterTemplateTest extends TestCase
{
    public function testEachFormHasAnIndependentWidget(): void
    {
        foreach (self::newsletterForms() as [$version, $ids, $newsletter]) {
            $this->assertIndependentWidgets($version, $ids, $newsletter);
        }
    }

    private function assertIndependentWidgets(string $version, array $ids, bool $newsletter): void
    {
        $block = $this->getMockBuilder(FriendlyCaptcha::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getWidgetId', 'getPuzzleEndpoint', 'getSiteKey', 'getLang'])
            ->getMock();
        $block->expects(self::atLeastOnce())->method('getWidgetId')->willReturn('imi_friendly_captcha_newsletter');
        $block->method('getPuzzleEndpoint')->willReturn('https://example.com/endpoint');
        $block->method('getSiteKey')->willReturn('test-key');
        $block->method('getLang')->willReturn('en');
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtmlAttr')->willReturnCallback(static fn ($value) => htmlspecialchars($value));
        $escaper->method('escapeUrl')->willReturnArgument(0);
        $secureRenderer = $this->createStub(SecureHtmlRenderer::class);
        $secureRenderer->method('renderTag')->willReturnCallback(
            static fn ($tag, $attributes, $content) => '<script>' . $content . '</script>'
        );
        ob_start();
        require dirname(__DIR__, 2) . '/view/frontend/templates/imi_friendly_captcha_' . $version . '.phtml';
        if ($newsletter) {
            require dirname(__DIR__, 2) . '/view/frontend/templates/imi_friendly_captcha_newsletter.phtml';
        }
        $html = ob_get_clean();
        // phpcs:ignore Magento2.Security.InsecureFunction.Found -- Runs the DOM fixture with fixed arguments.
        $process = proc_open(['node', __DIR__ . '/newsletter-dom.cjs'], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $pipes);
        fwrite($pipes[0], json_encode(compact('html', 'ids', 'version', 'newsletter')));
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        // phpcs:ignore Magento2.Security.InsecureFunction.Found -- Collects the DOM fixture exit status.
        self::assertSame(0, proc_close($process), $output);
    }

    public static function newsletterForms(): array
    {
        $cases = [];
        foreach (['v1', 'v2'] as $version) {
            foreach ([['newsletter-validate-detail', 'cms-newsletter'],
                ['newsletter-validate-detail', 'newsletter-validate-detail'],
                [], ['newsletter-validate-detail']] as $ids) {
                $cases[] = [$version, $ids, true];
            }
            $cases[] = [$version, ['contact-form'], false];
        }

        return $cases;
    }
}
