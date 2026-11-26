<?php

defined( 'ABSPATH' ) || exit;

function sample_filter_supported_types() {
	return array( 'search', 'select', 'radio', 'checkbox', 'range', 'month', 'sort' );
}

function sample_filter_normalize_month( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/D', $value ) ) {
		return '';
	}

	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value . '-01' );
	return $date && $date->format( 'Y-m' ) === $value ? $value : '';
}

function sample_filter_normalize_definition( $filter ) {
	$filter = is_array( $filter ) ? $filter : array();
	$type   = isset( $filter['type'] ) ? sanitize_key( $filter['type'] ) : 'select';
	if ( ! in_array( $type, sample_filter_supported_types(), true ) ) {
		$type = 'select';
	}

	$key = isset( $filter['key'] ) ? sanitize_key( $filter['key'] ) : '';
	if ( ! $key ) {
		return array();
	}

	$label = isset( $filter['label'] )
		? sanitize_text_field( $filter['label'] )
		: ucwords( str_replace( '-', ' ', $key ) );
	$source  = isset( $filter['source'] ) ? sanitize_key( $filter['source'] ) : $key;
	$url     = isset( $filter['url'] ) ? sanitize_key( $filter['url'] ) : $key;
	$default = array_key_exists( 'default', $filter ) ? $filter['default'] : null;
	$locked  = ! empty( $filter['locked'] );
	$value   = array_key_exists( 'value', $filter ) ? $filter['value'] : $default;

	if ( 'month' === $type ) {
		$default = sample_filter_normalize_month( $default );
		$value   = sample_filter_normalize_month( $value );
	}

	$options = array();
	foreach ( is_array( $filter['options'] ?? null ) ? $filter['options'] : array() as $option ) {
		if ( ! is_array( $option ) || ! array_key_exists( 'value', $option ) ) {
			continue;
		}

		$option_value = is_scalar( $option['value'] ) ? (string) $option['value'] : '';
		if ( '' === $option_value ) {
			continue;
		}

		$options[] = array(
			'value' => $option_value,
			'label' => isset( $option['label'] )
				? sanitize_text_field( $option['label'] )
				: $option_value,
		);
	}

	$normalized = array(
		'key'     => $key,
		'type'    => $type,
		'label'   => $label,
		'source'  => $source,
		'url'     => $url,
		'default' => $default,
		'locked'  => $locked,
		'value'   => $value,
		'options' => $options,
	);

	if ( 'range' === $type ) {
		$normalized['min']  = isset( $filter['min'] ) ? (float) $filter['min'] : 0;
		$normalized['max']  = isset( $filter['max'] ) ? (float) $filter['max'] : 100;
		$normalized['step'] = isset( $filter['step'] ) ? (float) $filter['step'] : 1;
		$comparison          = isset( $filter['comparison'] )
			? sanitize_key( $filter['comparison'] )
			: 'gte';
		$normalized['comparison'] = in_array( $comparison, array( 'gte', 'lte' ), true )
			? $comparison
			: 'gte';
	}

	if ( 'month' === $type ) {
		$min_month = sample_filter_normalize_month( $filter['min_month'] ?? '' );
		$max_month = sample_filter_normalize_month( $filter['max_month'] ?? '' );
		if ( $min_month && $max_month && $min_month > $max_month ) {
			$min_month = '';
			$max_month = '';
		}

		$clamp_month = static function ( $month ) use ( $min_month, $max_month ) {
			if ( ! $month ) {
				return '';
			}
			if ( $min_month && $month < $min_month ) {
				return $min_month;
			}
			if ( $max_month && $month > $max_month ) {
				return $max_month;
			}
			return $month;
		};

		$normalized['default']   = $clamp_month( $default );
		$normalized['value']     = $clamp_month( $value );
		$normalized['min_month'] = $min_month;
		$normalized['max_month'] = $max_month;
	}

	return $normalized;
}

function sample_filter_normalize_config( $config ) {
	$config = is_array( $config ) ? $config : array();
	$id     = isset( $config['id'] ) ? sanitize_key( $config['id'] ) : 'default';
	$filters = array();

	foreach ( is_array( $config['filters'] ?? null ) ? $config['filters'] : array() as $filter ) {
		$normalized = sample_filter_normalize_definition( $filter );
		if ( $normalized ) {
			$filters[] = $normalized;
		}
	}

	$normalized_config = array(
		'id'         => $id,
		'section_id' => isset( $config['section_id'] ) ? sanitize_key( $config['section_id'] ) : $id,
		'filters'    => $filters,
		'url_prefix' => isset( $config['url_prefix'] ) ? sanitize_key( $config['url_prefix'] ) : '',
		'mode'       => isset( $config['mode'] ) ? sanitize_key( $config['mode'] ) : 'dom',
	);

	if ( isset( $config['provider'] ) ) {
		$normalized_config['provider'] = sanitize_key( $config['provider'] );
	}

	return $normalized_config;
}
