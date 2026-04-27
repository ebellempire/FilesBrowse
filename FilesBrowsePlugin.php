<?php
/**
 * ACL assertion: passes when the role has the 'makePublic' privilege on Items.
 * Omeka uses this same check in Item.php and the admin item forms to gate the
 * public checkbox. It is never explicitly granted to researcher or contributor,
 * so only roles covered by the blanket allow (super, and any that inherit it)
 * pass. Tying to this privilege rather than role names means the gate stays
 * in sync with however the site's ACL assigns 'makePublic'.
 */
class FilesBrowse_AclAssert_CanMakePublic implements Zend_Acl_Assert_Interface
{
    public function assert(Zend_Acl $acl, $role = null, $resource = null, $privilege = null)
    {
        return $acl->isAllowed($role, 'Items', 'makePublic');
    }
}

/**
 * Files Browse plugin for Omeka Classic.
 *
 * Adds an admin page that lists files grouped/filtered by MIME type,
 * with counts per type and graceful fallbacks for non-visual media.
 */
class FilesBrowsePlugin extends Omeka_Plugin_AbstractPlugin
{
    protected $_hooks = array(
        'define_acl',
        'define_routes',
    );

    protected $_filters = array(
        'admin_navigation_main',
    );

    public function hookDefineRoutes($args)
    {
        // Only register on admin requests; the ACL also gates access.
        if (!is_admin_theme()) {
            return;
        }
        $args['router']->addRoute(
            'files_browse_index',
            new Zend_Controller_Router_Route(
                'files-browse',
                array(
                    'module'     => 'files-browse',
                    'controller' => 'index',
                    'action'     => 'browse',
                )
            )
        );
    }

    public function hookDefineAcl($args)
    {
        $acl = $args['acl'];
        if (!$acl->has('FilesBrowse_Index')) {
            $acl->addResource('FilesBrowse_Index');
        }
        $acl->allow(null, 'FilesBrowse_Index', null, new FilesBrowse_AclAssert_CanMakePublic());
    }

    /**
     * Add a link in the admin nav under the Files area.
     */
    public function filterAdminNavigationMain($nav)
    {
        $nav[] = array(
            'label'      => __('Files Browse'),
            'uri'        => url('files-browse'),
            'resource'   => 'FilesBrowse_Index',
            'privilege'  => 'index',
        );
        return $nav;
    }
}
