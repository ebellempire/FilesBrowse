<?php
/**
 * Browse files filtered by MIME type.
 */
class FilesBrowse_IndexController extends Omeka_Controller_AbstractActionController
{
    public function init()
    {
        $this->_helper->db->setDefaultModelName('File');
    }

    public function indexAction()
    {
        // Redirect bare /files-browse to the browse action.
        $this->_helper->redirector('browse');
    }

    public function browseAction()
    {
        $db = $this->_helper->db->getDb();

        // ---- 1. Build the MIME type dropdown with counts ----
        $sql = "
            SELECT
                COALESCE(NULLIF(mime_type, ''), '__unknown__') AS mt,
                COUNT(*) AS count
            FROM {$db->File}
            GROUP BY mt
            ORDER BY mt = '__unknown__' ASC, mt ASC
        ";
        $rows = $db->fetchAll($sql);

        $mimeTypes = array();
        foreach ($rows as $row) {
            $key = $row['mt'];
            $label = ($key === '__unknown__')
                ? __('(unknown)')
                : $key;
            $mimeTypes[$key] = $label . ' (' . $row['count'] . ')';
        }

        // ---- 2. Determine the current filters ----
        $selected       = trim((string) $this->getRequest()->getParam('mime_type', ''));
        $filenameFilter = trim((string) $this->getRequest()->getParam('filename', ''));

        // ---- 3. Build the file query via the File table's select ----
        $table  = $this->_helper->db->getTable('File');
        $select = $table->getSelect();

        // Whitelist of sortable columns.
        $sortableFields = array(
            'size'              => 'files.size',
            'original_filename' => 'files.original_filename',
            'mime_type'         => 'files.mime_type',
            'added'             => 'files.added',
            'modified'          => 'files.modified',
        );
        $sortField = trim((string) $this->getRequest()->getParam('sort_field', ''));
        $sortDir   = $this->getRequest()->getParam('sort_dir') === 'd' ? 'DESC' : 'ASC';

        if (isset($sortableFields[$sortField])) {
            $select->order($sortableFields[$sortField] . ' ' . $sortDir);
        } else {
            $select->order('files.id DESC');
        }

        if ($selected === '__unknown__') {
            $select->where('files.mime_type IS NULL OR files.mime_type = ?', '');
        } elseif ($selected !== '') {
            $select->where('files.mime_type = ?', $selected);
        }

        if ($filenameFilter !== '') {
            foreach (preg_split('/\s+/', $filenameFilter, -1, PREG_SPLIT_NO_EMPTY) as $token) {
                $escaped = addcslashes($token, '%_\\');
                $select->where('files.original_filename LIKE ?', '%' . $escaped . '%');
            }
        }

        // ---- 4. Paginate ----
        $page    = (int) $this->getRequest()->getParam('page', 1);
        $perPage = (int) get_option('per_page_admin') ?: 30;
        $select->limitPage($page, $perPage);

        $files = $table->fetchObjects($select);

        // Total count for pagination (clone select, strip limit/order, count rows).
        $countSelect = clone $select;
        $countSelect->reset(Zend_Db_Select::LIMIT_COUNT)
                    ->reset(Zend_Db_Select::LIMIT_OFFSET)
                    ->reset(Zend_Db_Select::ORDER)
                    ->reset(Zend_Db_Select::GROUP)
                    ->reset(Zend_Db_Select::COLUMNS)
                    ->columns(new Zend_Db_Expr('COUNT(*)'));
        $totalResults = (int) $db->fetchOne($countSelect);

        Zend_Registry::set('pagination', array(
            'page'          => $page,
            'per_page'      => $perPage,
            'total_results' => $totalResults,
        ));

        // ---- 5. Batch-load items to avoid one query per row in the view ----
        $itemIds = array_values(array_filter(array_unique(
            array_map(function($f) { return $f->item_id; }, $files)
        )));
        $itemsById = array();
        if ($itemIds) {
            $itemTable = $this->_helper->db->getTable('Item');
            $itemSelect = $itemTable->getSelect()->where('items.id IN (?)', $itemIds);
            foreach ($itemTable->fetchObjects($itemSelect) as $item) {
                $itemsById[$item->id] = $item;
            }
        }

        // ---- 6. Hand off to the view ----
        $this->view->mimeTypes      = $mimeTypes;
        $this->view->selected       = $selected;
        $this->view->filenameFilter = $filenameFilter;
        $this->view->files          = $files;
        $this->view->totalResults   = $totalResults;
        $this->view->itemsById      = $itemsById;
    }
}
