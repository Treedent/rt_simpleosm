<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Domain\Model;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2021 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * Osm
 */
class Osm extends AbstractEntity {
	/**
	 * Map title
	 *
	 * @var string
	 */
	protected string $title = '';

	/**
	 * Map latitude
	 *
	 * @var string
	 */
	protected string $latitude = '';

	/**
	 * Map longitude
	 *
	 * @var string
	 */
	protected string $longitude = '';

	/**
	 * Marker address
	 *
	 * @var string
	 */
	protected string $address = '';

	/**
	 * Marker icon
	 *
	 * @var integer
	 */
	protected int $markericon = 0;

	/**
	 * Map Marker Unic Id
	 *
	 * @var string
	 */
	 protected string $mapmarkeruid = '';

	/**
	 * Returns the title
	 * @return string $title
	 */
	public function getTitle(): string {
		return $this->title;
	}

	/**
	 * Sets the title
	 *
	 * @param string $title
	 * @return void
	 */
	public function setTitle(string $title): void {
		$this->title = $title;
	}

	/**
	 * Returns the latitude
	 * @return string $latitude
	 */
	public function getLatitude(): string {
		return $this->latitude;
	}

	/**
	 * Sets the latitude
	 *
	 * @param string $latitude
	 * @return void
	 */
	public function setLatitude(string $latitude): void {
		$this->latitude = $latitude;
	}

	/**
	 * Returns the longitude
	 * @return string $longitude
	 */
	public function getLongitude(): string {
		return $this->longitude;
	}

	/**
	 * Sets the longitude
	 *
	 * @param string $longitude
	 * @return void
	 */
	public function setLongitude(string $longitude): void {
		$this->longitude = $longitude;
	}

	/**
	 * Returns the address
	 * @return string $address
	 */
	public function getAddress(): string {
		return $this->address;
	}

	/**
	 * Sets the address
	 *
	 * @param string $address
	 * @return void
	 */
	public function setAddress(string $address): void {
		$this->address = $address;
	}

	/**
	 * Sets the uid
	 *
	 * @param int $uid
	 * @return void
	 */
	public function setUid(int $uid): void {
		$this->uid = $uid;
	}
	
	/**
	 * Returns the marker icon
	 * @return integer $markericon
	 */
	public function getMarkericon(): int {
		return $this->markericon;
	}

	/**
	 * Sets the marker icon
	 *
	 * @param integer $markericon
	 * @return void
	 */
	public function setMarkericon(int $markericon): void {
		$this->markericon = $markericon;
	}

	/**
	 * Returns the map marker unic id
	 * @return string $mapmarkeruid
	 */
	public function getMapmarkeruid(): string {
		return $this->mapmarkeruid;
	}

	/**
	 * Sets the map marker unic id
	 *
	 * @param string $mapmarkeruid
	 * @return void
	 */
	public function setMapmarkeruid(string $mapmarkeruid): void {
		$this->mapmarkeruid = $mapmarkeruid;
	}
}
