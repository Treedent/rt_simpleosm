<?php

/** @noinspection PhpUnusedParameterInspection */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Evaluation;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2026 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use SYRADEV\RtSimpleosm\Utility\Coordinates;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Exception;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Checks a coordinate when a map record is saved. An invalid value is not stored.
 */
abstract class AbstractCoordinateEvaluation
{
    private const LABELS = 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_be.xlf:simpleosm.coordinates.';

    /**
     * Called by DataHandler
     * @throws Exception
     */
    public function evaluateFieldValue(mixed $value, mixed $isIn, bool &$set): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }
        $coordinate = Coordinates::normalize($value, $this->getMaximum());
        if ($coordinate === null) {
            $set = false;
            $this->addErrorMessage($value);

            return $value;
        }

        return $coordinate;
    }

    abstract protected function getMaximum(): int;

    /**
     * @throws Exception
     */
    private function addErrorMessage(string $value): void
    {
        $languageService = $GLOBALS['LANG'] ?? null;
        // The message is kept in the session, which does not exist on the command line
        if (!$languageService instanceof LanguageService || Environment::isCli()) {
            return;
        }
        GeneralUtility::makeInstance(FlashMessageService::class)->getMessageQueueByIdentifier()->enqueue(
            new FlashMessage(
                sprintf($languageService->sL(self::LABELS . 'invalid.text'), $value, $this->getMaximum()),
                $languageService->sL(self::LABELS . 'invalid.title'),
                ContextualFeedbackSeverity::ERROR,
                true
            )
        );
    }
}
