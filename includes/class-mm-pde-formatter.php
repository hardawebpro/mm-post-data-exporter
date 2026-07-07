<?php
/**
 * Format row data into plain text, CSV, Markdown, or HTML.
 *
 * @package MM_Post_Data_Exporter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MM_PDE_Formatter
 */
class MM_PDE_Formatter {

	/**
	 * Column labels for header rows.
	 *
	 * @var array<string, string>
	 */
	private static $column_labels = array(
		'title'     => 'Title',
		'permalink' => 'Permalink',
		'post_id'   => 'Post ID',
		'category'  => 'Category',
		'tags'      => 'Tags',
		'author'    => 'Author',
		'date'      => 'Date',
		'status'    => 'Status',
		'excerpt'   => 'Excerpt',
		'post_type' => 'Post Type',
	);

	/**
	 * Format rows using the configured output format.
	 *
	 * @param array<int, array<string, string>> $rows Row data keyed by column slug.
	 * @return string
	 */
	public static function format_rows( array $rows ) {
		$settings = MM_PDE_Settings::get_settings();
		$columns  = $settings['columns'];

		if ( empty( $columns ) ) {
			return '';
		}

		switch ( $settings['output_format'] ) {
			case 'csv':
				return self::format_as_csv( $rows, $settings );
			case 'md':
				return self::format_as_markdown( $rows, $settings );
			case 'html':
				return self::format_as_html( $rows, $settings );
			case 'text':
			default:
				return self::format_as_text( $rows, $settings );
		}
	}

	/**
	 * Format rows as delimited plain text.
	 *
	 * @param array<int, array<string, string>> $rows     Row data.
	 * @param array<string, mixed>              $settings Plugin settings.
	 * @return string
	 */
	private static function format_as_text( array $rows, array $settings ) {
		$columns   = $settings['columns'];
		$delimiter = self::resolve_delimiter( $settings );
		$lines     = array();

		if ( ! empty( $settings['include_header'] ) ) {
			$lines[] = implode( $delimiter, self::get_header_labels( $columns ) );
		}

		foreach ( $rows as $row ) {
			$lines[] = implode( $delimiter, self::get_row_cells( $row, $columns ) );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Format rows as RFC 4180-style CSV.
	 *
	 * @param array<int, array<string, string>> $rows     Row data.
	 * @param array<string, mixed>              $settings Plugin settings.
	 * @return string
	 */
	private static function format_as_csv( array $rows, array $settings ) {
		$columns = $settings['columns'];
		$lines   = array();

		if ( ! empty( $settings['include_header'] ) ) {
			$lines[] = self::csv_line( self::get_header_labels( $columns ) );
		}

		foreach ( $rows as $row ) {
			$lines[] = self::csv_line( self::get_row_cells( $row, $columns ) );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Format rows as a Markdown table.
	 *
	 * @param array<int, array<string, string>> $rows     Row data.
	 * @param array<string, mixed>              $settings Plugin settings.
	 * @return string
	 */
	private static function format_as_markdown( array $rows, array $settings ) {
		$columns = $settings['columns'];
		$lines   = array();

		if ( ! empty( $settings['include_header'] ) ) {
			$header_cells = array_map( array( __CLASS__, 'escape_markdown_cell' ), self::get_header_labels( $columns ) );
			$lines[]      = '| ' . implode( ' | ', $header_cells ) . ' |';
			$lines[]      = '| ' . implode( ' | ', array_fill( 0, count( $columns ), '---' ) ) . ' |';
		}

		foreach ( $rows as $row ) {
			$cells   = self::get_row_cells( $row, $columns );
			$cells   = array_map( array( __CLASS__, 'escape_markdown_cell' ), $cells );
			$lines[] = '| ' . implode( ' | ', $cells ) . ' |';
		}

		return implode( "\n", $lines );
	}

	/**
	 * Format rows as an HTML table for rich-text clipboard paste.
	 *
	 * @param array<int, array<string, string>> $rows     Row data.
	 * @param array<string, mixed>              $settings Plugin settings.
	 * @return string
	 */
	private static function format_as_html( array $rows, array $settings ) {
		$columns = $settings['columns'];
		$html    = array( '<table>' );

		if ( ! empty( $settings['include_header'] ) ) {
			$html[] = '<thead><tr>';
			foreach ( self::get_header_labels( $columns ) as $label ) {
				$html[] = '<th>' . self::escape_html_cell( $label ) . '</th>';
			}
			$html[] = '</tr></thead>';
		}

		$html[] = '<tbody>';
		foreach ( $rows as $row ) {
			$html[] = '<tr>';
			foreach ( self::get_row_cells( $row, $columns ) as $index => $cell ) {
				$column = $columns[ $index ];
				if ( 'permalink' === $column && '' !== $cell ) {
					$html[] = '<td><a href="' . esc_url( $cell ) . '">' . self::escape_html_cell( $cell ) . '</a></td>';
				} else {
					$html[] = '<td>' . self::escape_html_cell( $cell ) . '</td>';
				}
			}
			$html[] = '</tr>';
		}
		$html[] = '</tbody></table>';

		return implode( '', $html );
	}

	/**
	 * Get human-readable header labels for selected columns.
	 *
	 * @param string[] $columns Column slugs.
	 * @return string[]
	 */
	private static function get_header_labels( array $columns ) {
		$labels = array();
		foreach ( $columns as $column ) {
			$labels[] = isset( self::$column_labels[ $column ] )
				? self::$column_labels[ $column ]
				: ucfirst( str_replace( '_', ' ', $column ) );
		}
		return $labels;
	}

	/**
	 * Extract cell values for a row in column order.
	 *
	 * @param array<string, string> $row     Row data.
	 * @param string[]              $columns Column slugs.
	 * @return string[]
	 */
	private static function get_row_cells( array $row, array $columns ) {
		$cells = array();
		foreach ( $columns as $column ) {
			$cells[] = isset( $row[ $column ] ) ? $row[ $column ] : '';
		}
		return $cells;
	}

	/**
	 * Build a single CSV line with proper quoting.
	 *
	 * @param string[] $fields Field values.
	 * @return string
	 */
	private static function csv_line( array $fields ) {
		$escaped = array();
		foreach ( $fields as $field ) {
			$field     = str_replace( '"', '""', (string) $field );
			$escaped[] = '"' . $field . '"';
		}
		return implode( ',', $escaped );
	}

	/**
	 * Escape a value for use inside a Markdown table cell.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function escape_markdown_cell( $value ) {
		$value = str_replace( array( '|', "\r\n", "\n", "\r" ), array( '\\|', ' ', ' ', ' ' ), (string) $value );
		return trim( $value );
	}

	/**
	 * Escape a value for use inside HTML table cells.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function escape_html_cell( $value ) {
		return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Resolve stored delimiter value to actual character(s).
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	private static function resolve_delimiter( array $settings ) {
		$delimiter = $settings['delimiter'] ?? 'pipe';

		if ( 'custom' === $delimiter ) {
			return $settings['custom_delimiter'] ?? '|';
		}

		switch ( $delimiter ) {
			case 'tab':
				return "\t";
			case 'comma':
				return ',';
			case 'semicolon':
				return ';';
			case 'pipe':
			default:
				return '|';
		}
	}
}
