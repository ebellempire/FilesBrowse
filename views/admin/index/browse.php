<?php
$pageTitle = __('Browse Files');
echo head(array('title' => $pageTitle, 'bodyclass' => 'files browse'));
?>

<style>
   .filter-summary {
      display: inline-block;
      background: #fafad2;
      color: #9F6D00;
      border: 1px solid rgba(159, 109, 0, 0.25);
      padding: 5px 15px;
      border-radius: 50vh;

      [class^="results"] {
         color: #390700;
         font-style: italic;
         font-weight: 600;
      }
   }

   table#files {
      .file-outer {
         width: 100%;
      }
      .filename {
         font-weight: 600;
         word-wrap: anywhere;
      }
      .file-info {
         display: flex;
         flex-direction: row;
      }

      .file-details-list {
         list-style: square;
         background: #f2f2f2;
         padding: 10px 10px 10px 20px;
         margin-top: 10px;
      }

      .files-browse-thumbnail {
         flex-shrink: 0;
         flex-grow: 0;
         width: 100px;
         display: block;
         padding: 0 10px 10px 0;

         img {
            width: 100%;
         }
      }

      th,
      .mime,
      .size,
      .date {
         text-wrap: nowrap;
      }
   }
</style>

<?php echo flash(); ?>

<script>
   function filesBrowseSubmit(form) {
      var fn = form.querySelector('#filename');
      if (fn && fn.value.trim() === '') fn.disabled = true;
      var mt = form.querySelector('#mime_type');
      if (mt && mt.value === '') mt.disabled = true;
      return true;
   }
</script>

<form action="<?php echo html_escape(url('files-browse')); ?>" method="get" id="files-browse-filter" onsubmit="return filesBrowseSubmit(this);">
   <div class="field">
      <div class="two columns alpha">
         <label for="mime_type"><?php echo __('MIME Type'); ?></label>
      </div>
      <div class="five columns omega inputs">
         <select name="mime_type" id="mime_type" onchange="filesBrowseSubmit(this.form); this.form.submit();">
            <option value=""><?php echo __('All files'); ?></option>
            <?php foreach ($mimeTypes as $value => $label): ?>
            <option value="<?php echo html_escape($value); ?>" <?php if ($selected === (string) $value) echo 'selected="selected"'; ?>>
               <?php echo html_escape($label); ?>
            </option>
            <?php endforeach; ?>
         </select>
      </div>
   </div>
   <div class="field">
      <div class="two columns alpha">
         <label for="filename"><?php echo __('Filename Contains'); ?></label>
      </div>
      <div class="five columns omega inputs">
         <input type="text" name="filename" id="filename" value="<?php echo html_escape($filenameFilter); ?>">
      </div>
   </div>
   <div class="field">
      <div class="two columns alpha">&nbsp;</div>
      <div class="five columns omega inputs">
         <button type="submit" class="small blue button"><?php echo __('Filter'); ?></button>
         <a href="<?php echo html_escape(url('files-browse')); ?>" class="small button"><?php echo __('Reset'); ?></a>
      </div>
   </div>
</form>

<p class="filter-summary"><?php
        $countSpan = '<span class="results-count">' . number_format($totalResults) . '</span>';

        $conditions = array();
        if ($selected === '__unknown__') {
            $conditions[] = __('type') . ' <span class="results-type">' . __('unknown') . '</span>';
        } elseif ($selected !== '') {
            $conditions[] = __('type') . ' <span class="results-type">' . html_escape($selected) . '</span>';
        }
        if ($filenameFilter !== '') {
            $tokens = preg_split('/\s+/', $filenameFilter, -1, PREG_SPLIT_NO_EMPTY);
            $quoted = array_map(function($t) { return '&ldquo;' . html_escape($t) . '&rdquo;'; }, $tokens);
            $termList = implode(' ' . __('AND') . ' ', $quoted);
            $conditions[] = __('filename containing') . ' <span class="results-filename">' . $termList . '</span>';
        }

        $suffix = $conditions ? ' ' . __('with') . ' ' . implode(' ' . __('and') . ' ', $conditions) : '';
        echo sprintf(__(plural('%s result%s.', '%s results%s.', $totalResults)), $countSpan, $suffix);
    ?></p>

<?php if (!empty($files)): ?>
<table id="files" class="full">
   <thead>
      <tr>
         <?php echo browse_sort_links(
                    array(
                        __('Filename')    => 'original_filename',
                        __('MIME Type')   => 'mime_type',
                        __('Size')        => 'size',
                        __('Added')       => 'added',
                        __('Modified')    => 'modified',
                    ),
                    array('link_tag' => 'th scope="col"', 'list_tag' => '')
                ); ?>
      </tr>
   </thead>
   <tbody>
      <?php foreach ($files as $file): ?>
      <tr>
         <td class="file-info">
            <?php echo link_to($file, 'show', record_image($file, 'square_thumbnail'), array('class'=>'files-browse-thumbnail')); ?>

               <div class="file-outer">
                  <div class="filename">
                     <?php echo link_to($file, 'show', html_escape($file->original_filename)); ?>
                  </div>

                  <?php if ($file->item_id):?>
                     <ul class="file-details-list">
                        <li class="file-download"><?php echo __('Original File: '); ?><a href="<?php echo html_escape($file->getWebPath('original')); ?>" download="<?php echo html_escape($file->original_filename); ?>"><?php echo __('Download'); ?></a>
                        </li>
                        <?php if ($title = metadata($file, array('Dublin Core', 'Title'))): ?>
                           <li class="file-title"><?php echo __('Display Title: '); ?><?php echo $title; ?></li>
                        <?php endif; ?>

                        <?php if ($item = ($itemsById[$file->item_id] ?? null)): ?>
                           <li class="item-title"><?php echo __('Appears in: '); ?><a href="<?php echo admin_url('items/show/' . $file->item_id); ?>"><?php echo metadata($item, array('Dublin Core', 'Title')) ?: html_escape(sprintf(__('Item #%d'), $file->item_id)); ?></a></li>
                        <?php endif; ?>
                     <?php endif; ?>
                  </ul>
               </div>

         </td>
         <td>
            <span class="mime">
               <?php
                        $mt = $file->mime_type;
                        echo ($mt === null || $mt === '')
                            ? '<em>' . __('(unknown)') . '</em>'
                            : html_escape($mt);
                        ?>
            </span>
         </td>
         <td>
            <span class="size"><?php
                        $bytes = (int) $file->size;
                        if ($bytes >= 1073741824) {
                            echo number_format($bytes / 1073741824, 2) . ' GB';
                        } elseif ($bytes >= 1048576) {
                            echo number_format($bytes / 1048576, 2) . ' MB';
                        } elseif ($bytes >= 1024) {
                            echo number_format($bytes / 1024, 1) . ' KB';
                        } else {
                            echo $bytes . ' B';
                        }
                    ?></span>
         </td>
         <td><span class="date"><?php echo format_date($file->added); ?></span></td>
         <td><span class="date"><?php echo format_date($file->modified); ?></span></td>
      </tr>
      <?php endforeach; ?>
   </tbody>
</table>

<div class="pagination"><?php echo pagination_links(); ?></div>
<?php endif; ?>


<?php echo foot(); ?>