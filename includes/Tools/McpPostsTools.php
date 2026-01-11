<?php //phpcs:ignore
declare( strict_types=1 );

namespace Automattic\WordpressMcp\Tools;

use Automattic\WordpressMcp\Core\RegisterMcpTool;

/**
 * Class for managing MCP Posts Tools functionality.
 */
class McpPostsTools {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wordpress_mcp_init', array( $this, 'register_tools' ) );
		// WordPress REST APIエンドポイントとして登録
		add_action( 'rest_api_init', array( $this, 'register_rest_endpoints' ) );
	}

	/**
	 * Register custom REST API endpoints.
	 * これによりブラウザから直接アクセス可能になる
	 */
	public function register_rest_endpoints(): void {
		register_rest_route(
			'mcp/v1',
			'/get-post-id-by-slug',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_post_id_by_slug_rest' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'slug' => array(
						'required'          => true,
						'type'              => 'string',
						'description'       => 'The post slug (URL-friendly name)',
						'validate_callback' => function( $param ) {
							return is_string( $param ) && ! empty( $param );
						},
					),
					'post_type' => array(
						'default'           => 'post',
						'type'              => 'string',
						'description'       => 'Optional. Post type to search in. Defaults to "post"',
						'validate_callback' => function( $param ) {
							return is_string( $param );
						},
					),
				),
			)
		);
	}

	/**
	 * REST API endpoint callback for getting post ID by slug.
	 *
	 * @param \WP_REST_Request $request The REST request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_post_id_by_slug_rest( $request ) {
		$slug      = $request->get_param( 'slug' );
		$post_type = $request->get_param( 'post_type' );

		$post = get_page_by_path( $slug, OBJECT, $post_type );

		if ( ! $post ) {
			return new \WP_Error(
				'post_not_found',
				sprintf( 'No %s found with slug: %s', $post_type, $slug ),
				array(
					'status'    => 404,
					'slug'      => $slug,
					'post_type' => $post_type,
				)
			);
		}

		return rest_ensure_response(
			array(
				'id'        => $post->ID,
				'slug'      => $post->post_name,
				'title'     => $post->post_title,
				'post_type' => $post->post_type,
				'status'    => $post->post_status,
				'link'      => get_permalink( $post->ID ),
			)
		);
	}

	/**
	 * Register the tools.
	 */
	public function register_tools(): void {
		
		// MCPツールとして登録（rest_aliasで上記のREST APIエンドポイントを参照）
		new RegisterMcpTool(
			array(
				'name'        => 'wp_get_post_id_by_slug',
				'description' => 'Get WordPress post ID by slug. Use this when you need to find a post by its URL slug (e.g., "minoxidil-hair" from https://example.com/blog/minoxidil-hair/). Returns the post ID which can then be used with wp_get_post. Works with subdirectory WordPress installations.',
				'type'        => 'read',
				'rest_alias'  => array(
					'route'  => '/mcp/v1/get-post-id-by-slug',
					'method' => 'GET',
				),
				'annotations' => array(
					'title'         => 'Get Post ID by Slug',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);
		
		new RegisterMcpTool(
			array(
				'name'        => 'wp_posts_search',
				'description' => 'Search and filter WordPress posts with pagination',
				'type'        => 'read',
				'rest_alias'  => array(
					'route'  => '/wp/v2/posts',
					'method' => 'GET',
				),
				'annotations' => array(
					'title'         => 'Search Posts',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		new RegisterMcpTool(
			array(
				'name'        => 'wp_get_post',
				'description' => 'Get a WordPress post by ID',
				'type'        => 'read',
				'rest_alias'  => array(
					'route'  => '/wp/v2/posts/(?P<id>[\d]+)',
					'method' => 'GET',
				),
				'annotations' => array(
					'title'         => 'Get Post',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		new RegisterMcpTool(
			array(
				'name'        => 'wp_add_post',
				'description' => 'Add a new WordPress post',
				'type'        => 'create',
				'rest_alias'  => array(
					'route'                   => '/wp/v2/posts',
					'method'                  => 'POST',
					'inputSchemaReplacements' => array( // this will replace the defined elements in the default input schema with the new ones.
						'properties' => array(
							'title'   => array(
								'type' => 'string',
							),
							'content' => array(
								'type'        => 'string',
								'description' => 'The content of the post in a valid Guttenberg block format',
							),
							'excerpt' => array(
								'type' => 'string',
							),
						),
						'required'   => array(
							'title',
							'content',
						),
					),
				),
				'annotations' => array(
					'title'           => 'Add Post',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => false,
					'openWorldHint'   => false,
				),
			),
		);

		new RegisterMcpTool(
			array(
				'name'        => 'wp_update_post',
				'description' => 'Update a WordPress post by ID',
				'type'        => 'update',
				'rest_alias'  => array(
					'route'  => '/wp/v2/posts/(?P<id>[\d]+)',
					'method' => 'PUT',
				),
				'annotations' => array(
					'title'           => 'Update Post',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);

		new RegisterMcpTool(
			array(
				'name'        => 'wp_delete_post',
				'description' => 'Delete a WordPress post by ID',
				'type'        => 'delete',
				'rest_alias'  => array(
					'route'  => '/wp/v2/posts/(?P<id>[\d]+)',
					'method' => 'DELETE',
				),
				'annotations' => array(
					'title'           => 'Delete Post',
					'readOnlyHint'    => false,
					'destructiveHint' => true,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);

		// list all categories.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_list_categories',
				'description' => 'List all WordPress post categories',
				'type'        => 'read',
				'rest_alias'  => array(
					'route'  => '/wp/v2/categories',
					'method' => 'GET',
				),
				'annotations' => array(
					'title'         => 'List Categories',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		// add a new category.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_add_category',
				'description' => 'Add a new WordPress post category',
				'type'        => 'create',
				'rest_alias'  => array(
					'route'  => '/wp/v2/categories',
					'method' => 'POST',
				),
				'annotations' => array(
					'title'           => 'Add Category',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => false,
					'openWorldHint'   => false,
				),
			)
		);

		// update category.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_update_category',
				'description' => 'Update a WordPress post category',
				'type'        => 'update',
				'rest_alias'  => array(
					'route'  => '/wp/v2/categories/(?P<id>[\d]+)',
					'method' => 'PUT',
				),
				'annotations' => array(
					'title'           => 'Update Category',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);

		// delete category.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_delete_category',
				'description' => 'Delete a WordPress post category',
				'type'        => 'delete',
				'rest_alias'  => array(
					'route'  => '/wp/v2/categories/(?P<id>[\d]+)',
					'method' => 'DELETE',
				),
				'annotations' => array(
					'title'           => 'Delete Category',
					'readOnlyHint'    => false,
					'destructiveHint' => true,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);

		// list all tags.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_list_tags',
				'description' => 'List all WordPress post tags',
				'type'        => 'read',
				'rest_alias'  => array(
					'route'  => '/wp/v2/tags',
					'method' => 'GET',
				),
				'annotations' => array(
					'title'         => 'List Tags',
					'readOnlyHint'  => true,
					'openWorldHint' => false,
				),
			)
		);

		// add new tag.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_add_tag',
				'description' => 'Add a new WordPress post tag',
				'type'        => 'create',
				'rest_alias'  => array(
					'route'  => '/wp/v2/tags',
					'method' => 'POST',
				),
				'annotations' => array(
					'title'           => 'Add Tag',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => false,
					'openWorldHint'   => false,
				),
			)
		);

		// update tag.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_update_tag',
				'description' => 'Update a WordPress post tag',
				'type'        => 'update',
				'rest_alias'  => array(
					'route'  => '/wp/v2/tags/(?P<id>[\d]+)',
					'method' => 'PUT',
				),
				'annotations' => array(
					'title'           => 'Update Tag',
					'readOnlyHint'    => false,
					'destructiveHint' => false,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);

		// delete tag.
		new RegisterMcpTool(
			array(
				'name'        => 'wp_delete_tag',
				'description' => 'Delete a WordPress post tag',
				'type'        => 'delete',
				'rest_alias'  => array(
					'route'  => '/wp/v2/tags/(?P<id>[\d]+)',
					'method' => 'DELETE',
				),
				'annotations' => array(
					'title'           => 'Delete Tag',
					'readOnlyHint'    => false,
					'destructiveHint' => true,
					'idempotentHint'  => true,
					'openWorldHint'   => false,
				),
			)
		);
	}
}
