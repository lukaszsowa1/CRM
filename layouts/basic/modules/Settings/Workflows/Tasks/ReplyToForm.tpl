 {*<!-- {[The file is published on the basis of YetiForce Public License 7.0 that can be found in the following directory: licenses/LicenseEN.txt or yetiforce.com]} -->*}
 {strip}
	 <!-- tpl-Settings-Workflows-Tasks-ReplyToForm -->
	 <div class="row pb-3">
	 	{assign var=EMAIL value=settype($TASK_OBJECT->reply_to, 'array')}
	 	<span class="col-md-4 col-form-label text-right">{\App\Language::translate('LBL_MAIL_REPLY_TO', $QUALIFIED_MODULE)}</span>
	 	<div class="col-md-8">
	 		<select class="select2 form-control" name="reply_to"
	 			data-placeholder="{\App\Language::translate('LBL_SELECT_FIELD',$QUALIFIED_MODULE)}"
	 			multiple="multiple">
	 			{assign var=TEXT_PARSER value=App\TextParser::getInstance($SOURCE_MODULE)}
	 			{foreach item=FIELDS key=BLOCK_NAME from=$TEXT_PARSER->getRecordVariable('email')}
		 			<optgroup label="{$BLOCK_NAME}">
		 				{foreach item=ITEM from=$FIELDS}
			 				<option value="{$ITEM['var_value']}" data-label="{$ITEM['var_label']}"
			 					{if isset($TASK_OBJECT->reply_to) && $TASK_OBJECT->reply_to && in_array($ITEM['var_value'],$TASK_OBJECT->reply_to)}selected="" {/if}>
			 					{$ITEM['label']}
			 				</option>
		 				{/foreach}
		 			</optgroup>
	 			{/foreach}
	 			{foreach item=FIELDS from=$TEXT_PARSER->getRelatedVariable('email')}
		 			{foreach item=RELATED_FIELDS key=BLOCK_NAME from=$FIELDS}
			 			<optgroup label="{$BLOCK_NAME}">
			 				{foreach item=ITEM from=$RELATED_FIELDS}
				 				<option value="{$ITEM['var_value']}" data-label="{$ITEM['var_label']}"
				 					{if isset($TASK_OBJECT->reply_to) && $TASK_OBJECT->reply_to && in_array($ITEM['var_value'],$TASK_OBJECT->reply_to)}selected="" {/if}>
				 					{$ITEM['label']}
				 				</option>
			 				{/foreach}
			 			</optgroup>
		 			{/foreach}
	 			{/foreach}
	 			{foreach item=RELATED_FIELDS key=BLOCK_NAME from=$TEXT_PARSER->getRelatedLevelVariable('email')}
		 			<optgroup label="{$BLOCK_NAME}">
		 				{foreach item=ITEM from=$RELATED_FIELDS}
			 				<option value="{$ITEM['var_value']}" data-label="{$ITEM['var_label']}"
			 					{if isset($TASK_OBJECT->reply_to) && $TASK_OBJECT->reply_to && in_array($ITEM['var_value'],$TASK_OBJECT->reply_to)}selected="" {/if}>
			 					{$ITEM['label']}
			 				</option>
		 				{/foreach}
		 			</optgroup>
	 			{/foreach}
	 		</select>
	 	</div>
	 </div>
	 <!-- /tpl-Settings-Workflows-Tasks-ReplyToForm -->
{/strip}
