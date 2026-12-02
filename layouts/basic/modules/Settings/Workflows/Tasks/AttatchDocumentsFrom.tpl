 {*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
 {strip}
	 <!-- tpl-Settings-Workflows-Tasks-AttatchDocumentsFrom -->
	 <div class="row pb-3">
	 	<span class="col-md-4 col-form-label text-right">{\App\Language::translate('LBL_ATTACH_DOCS_FROM_RELATED_MODULE', $QUALIFIED_MODULE)}</span>
	 	<div class="col-md-8">
	 		<select class="select2 form-control" name="attachments" data-select="allowClear"
	 			data-placeholder="{\App\Language::translate('LBL_SELECT_FIELD',$QUALIFIED_MODULE)}">
	 			<option value="">{\App\Language::translate('LBL_NONE')}</option>
	 			{if !empty($DOCUMENTS_MODULE)}
		 			<option value="{$SOURCE_MODULE}" {if isset($TASK_OBJECT->attachments) && $TASK_OBJECT->attachments === $SOURCE_MODULE}selected="selected" {/if}>{\App\Language::translate($SOURCE_MODULE,$SOURCE_MODULE)}</option>
	 			{/if}
	 			{foreach from=$DOCUMENTS_RELATED_MODULES item=RELATED_MODULES}
		 			{foreach from=$RELATED_MODULES key=RELATED_MODULE_NAME item=FIELD_MODEL}
			 			<option value="{$RELATED_MODULE_NAME}::{$FIELD_MODEL->getFieldName()}"
			 				{if isset($TASK_OBJECT->attachments) && $TASK_OBJECT->attachments === {$RELATED_MODULE_NAME}|cat:'::'|cat:{$FIELD_MODEL->getFieldName()}}selected="selected" {/if}>
			 				{\App\Language::translate($FIELD_MODEL->getFieldLabel(),$SOURCE_MODULE)}&nbsp;({$FIELD_MODEL->getFieldName()})&nbsp;-&nbsp;{\App\Language::translate($RELATED_MODULE_NAME,$RELATED_MODULE_NAME)}
			 			</option>
		 			{/foreach}
	 			{/foreach}
	 			{foreach from=$DOCUMENTS_MULTI_REFERENCE_FIELD key=FIELD_NAME item=FIELD_MODEL}
		 			<option value="{$FIELD_NAME}::allAttachments"
		 				{if isset($TASK_OBJECT->attachments) && $TASK_OBJECT->attachments === "{$FIELD_NAME}::allAttachments"}selected="selected" {/if}>
		 				{\App\Language::translate($FIELD_MODEL->getFieldLabel(),$SOURCE_MODULE)} - {App\Language::translate("LBL_ALL_ATTACHMENTS", $QUALIFIED_MODULE)}
		 			</option>
		 			<option value="{$FIELD_NAME}::latestAttachments" {if isset($TASK_OBJECT->attachments) && $TASK_OBJECT->attachments === "{$FIELD_NAME}::latestAttachments"}selected="selected" {/if}>
		 				{\App\Language::translate($FIELD_MODEL->getFieldLabel(),$SOURCE_MODULE)} - {App\Language::translate("LBL_LATEST_ATTACHMENTS", $QUALIFIED_MODULE)}
		 			</option>
	 			{/foreach}

	 		</select>
	 	</div>
	 </div>
	 <div class="row pb-3">
	 	<span class="col-md-4 col-form-label text-right">{\App\Language::translate('LBL_ATTACH_DOCS_FROM_FIELDS', $QUALIFIED_MODULE)}</span>
	 	<div class="col-md-8">
	 		{assign var=IS_FIELDS_WITH_FILES value=isset($TASK_OBJECT->filesFromFields) && is_array($TASK_OBJECT->filesFromFields)}
	 		<select class="select2 form-control" name="filesFromFields"
	 			data-placeholder="{\App\Language::translate('LBL_SELECT_FIELD',$QUALIFIED_MODULE)}"
	 			multiple="multiple">
	 			{if !empty($LIST_FIELDS_WITH_FILES['fieldsRecord'])}
		 			<optgroup label="{\App\Language::translate('LBL_FILE_RECORD_FIELDS',$QUALIFIED_MODULE)}">
		 				{foreach item=FIELD_LABEL key=FIELD_KEY from=$LIST_FIELDS_WITH_FILES['fieldsRecord']}
			 				<option value="{$FIELD_KEY}" data-label="{$FIELD_LABEL}"
			 					{if isset($TASK_OBJECT->filesFromFields) && (($IS_FIELDS_WITH_FILES && in_array($FIELD_KEY, $TASK_OBJECT->filesFromFields)) || ($TASK_OBJECT->filesFromFields eq $FIELD_KEY))}selected="" {/if}>
			 					{$FIELD_LABEL}
			 				</option>
		 				{/foreach}
		 			</optgroup>
	 			{/if}
	 			{if !empty($LIST_FIELDS_WITH_FILES['fieldsRelated'])}
		 			<optgroup label="{\App\Language::translate('LBL_FILE_RECORD_RELATED_FIELDS',$QUALIFIED_MODULE)}">
		 				{foreach item=FIELD_LABEL key=FIELD_KEY from=$LIST_FIELDS_WITH_FILES['fieldsRelated']}
			 				<option value="{$FIELD_KEY}" data-label="{$FIELD_LABEL}"
			 					{if isset($TASK_OBJECT->filesFromFields) && (($IS_FIELDS_WITH_FILES && in_array($FIELD_KEY, $TASK_OBJECT->filesFromFields)) || ($TASK_OBJECT->filesFromFields eq $FIELD_KEY))}selected="" {/if}>
			 					{$FIELD_LABEL}
			 				</option>
		 				{/foreach}
		 			</optgroup>
	 			{/if}
	 		</select>
	 	</div>
	 </div>
	 <!-- /tpl-Settings-Workflows-Tasks-AttatchDocumentsFrom -->
{/strip}
