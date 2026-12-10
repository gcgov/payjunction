<?php

/*
 * Coding standard for this package. The rules keep the existing house style:
 * tabs, spaces inside parentheses, a space before a return type colon,
 * and "else", "catch" and "finally" on their own line.
 */

$finder = ( new PhpCsFixer\Finder() )
	->in( [ __DIR__ . '/src', __DIR__ . '/tests' ] )
	->append( [ __FILE__ ] );

return ( new PhpCsFixer\Config() )
	->setRiskyAllowed( false )
	->setIndent( "\t" )
	->setLineEnding( "\n" )
	->setFinder( $finder )
	->setRules( [
		//files
		'encoding'                                    => true,
		'full_opening_tag'                            => true,
		'no_closing_tag'                              => true,
		'line_ending'                                 => true,
		'single_blank_line_at_eof'                    => true,
		'indentation_type'                            => true,
		'no_trailing_whitespace'                      => true,
		'no_trailing_whitespace_in_comment'           => true,
		'no_whitespace_in_blank_line'                 => true,

		//namespaces and imports
		'no_leading_import_slash'                     => true,
		'no_unused_imports'                           => true,
		'single_import_per_statement'                 => true,

		//casing
		'constant_case'                               => [ 'case' => 'lower' ],
		'lowercase_keywords'                          => true,
		'lowercase_cast'                              => true,
		'lowercase_static_reference'                  => true,
		'magic_constant_casing'                       => true,
		'magic_method_casing'                         => true,
		'native_function_casing'                      => true,
		'native_type_declaration_casing'              => true,

		//spaces
		'spaces_inside_parentheses'                   => [ 'space' => 'single' ],
		'cast_spaces'                                 => [ 'space' => 'single' ],
		'concat_space'                                => [ 'spacing' => 'one' ],
		'return_type_declaration'                     => [ 'space_before' => 'one' ],
		'no_spaces_after_function_name'               => true,
		'method_argument_space'                       => [ 'on_multiline' => 'ignore' ],
		'whitespace_after_comma_in_array'             => true,
		'no_whitespace_before_comma_in_array'         => true,
		'type_declaration_spaces'                     => [ 'elements' => [ 'function' ] ],
		'compact_nullable_type_declaration'           => true,
		'no_space_around_double_colon'                => true,
		'object_operator_without_whitespace'          => true,
		'ternary_operator_spaces'                     => true,
		'binary_operator_spaces'                      => [ 'default' => 'at_least_single_space' ],
		'unary_operator_spaces'                       => true,

		//control structures
		'control_structure_continuation_position'     => [ 'position' => 'next_line' ],
		'elseif'                                      => true,
		'no_empty_statement'                          => true,
		'no_unneeded_control_parentheses'             => true,

		//arrays, strings and types
		'array_syntax'                                => [ 'syntax' => 'short' ],
		'normalize_index_brace'                       => true,
		'single_quote'                                => true,
		'short_scalar_cast'                           => true,
		'nullable_type_declaration_for_default_null_value' => true,

		//classes
		'visibility_required'                         => true,

		//comments
		'no_empty_phpdoc'                             => true,
		'phpdoc_trim'                                 => true,
		'phpdoc_scalar'                               => true,
		'phpdoc_indent'                               => true,
	] );
