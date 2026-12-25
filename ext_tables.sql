#
# Table structure for table 'tx_rtsimpleosm_domain_model_osm'
#
CREATE TABLE tx_rtsimpleosm_domain_model_osm (
	title varchar(255) DEFAULT '' NOT NULL,
	address text,
	latitude varchar(255) DEFAULT '' NOT NULL,
	longitude varchar(255) DEFAULT '' NOT NULL,
	markericon smallint(3) unsigned DEFAULT '0' NOT NULL,
	mapmarkeruid varchar(9) DEFAULT '' NOT NULL
);

#
# Table structure for table 'tt_address'
#
CREATE TABLE tt_address (
	markericon smallint(3) unsigned DEFAULT '0' NOT NULL
);
