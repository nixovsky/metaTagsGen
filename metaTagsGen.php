<?php
$template = $modx->getOption('template', $scriptProperties);
$optionsData = [];
$currentId = $modx->resource->get('id');
$product = $modx->getObject('msProduct', $currentId);
$productOptions = $modx->getCollection('msProductOption', ['product_id' => $currentId]);
$categoryId = $modx->resource->get('parent');
$category = $modx->getObject('modResource', $categoryId);
$categoryName = $category->get('pagetitle');

if (!function_exists('makePlaceholderValue')){
	function makePlaceholderValue($varName, $optionsData, $product){
		if(in_array($varName, ['parent', 'parents', 'category', 'categories'])){
			$result = $optionsData['parent'];
		}else{
			$measureUnit = $optionsData[$varName]['measure_unit'] ? ' '.$optionsData[$varName]['measure_unit'] : '';
			
			$result = !empty($optionsData[$varName]['value'])
					    ? $optionsData[$varName]['value'] . $measureUnit
					    : $product->get($varName);
		}
		return $result;
	};
}

foreach ($productOptions as $option) {
    $key = $option->get('key');
    $msOption = $option->getOne('Option');
    
    $optionsData[$key] = [
        'key' => $key,
        'caption' => $msOption ? $msOption->get('caption') : '',
        'value' => $option->get('value'),
        'measure_unit' => $msOption ? $msOption->get('measure_unit') : '',
        'product_id' => $currentId
    ];
}
$optionsData['parent'] = $categoryName;

// Поиск и замена условных конструкций
preg_match_all('/\[([^\[\]]*\[[^\]]+\][^\[\]]*)\]/', $template, $conditionalMatches);

foreach ($conditionalMatches[0] as $index => $conditionalBlock) {
	$innerContent = $conditionalMatches[1][$index];
	preg_match('/\[([^\]]+)\]/', $innerContent, $varMatch);
	if (isset($varMatch[1])) {
        $varName = $varMatch[1];
        // Проверяем, существует ли переменная и не пустая ли она
        if (isset($varName) && $varName !== '') {
        	$placeholderValue = makePlaceholderValue($varName, $optionsData, $product);
            if (!empty($placeholderValue)){
            	$replaced = str_replace("[$varName]", $placeholderValue, $innerContent);
	            // Заменяем весь условный блок на обработанное содержимое
	            $template = str_replace($conditionalBlock, $replaced, $template);
            } else {
	            // Если переменная пустая или не существует - удаляем весь блок
	            $template = str_replace($conditionalBlock, '', $template);
        	}
        }
    }
}

// Замена переменных
preg_match_all('/\[([^\]]+)\]/', $template, $matches);
$placeholders = $matches[1];

foreach ($placeholders as $placeholder) {
    if (isset($placeholder)) {
    	$placeholderValue = makePlaceholderValue($placeholder, $optionsData, $product);
        $template = str_replace("[$placeholder]", $placeholderValue, $template);
    }
}

$clearResult = preg_replace('/\s+/u', ' ', $template);

return htmlspecialchars($clearResult, ENT_QUOTES, 'UTF-8');
