<?php

/* Does not use session. */

if (isset($_GET['uid'])) $uid = $_GET['uid'];
else $uid=-1;

require_once('SetaPDF/Autoload.php');
require_once('Setasign-functions.php');

$pdfContent = file_get_contents('php://input');
$document = SetaPDF_Core_Document::loadByString($pdfContent);

// get the ord_id from the form
$formFiller = new SetaPDF_FormFiller($document);
$fields = $formFiller->getFields();
$ord_id = $fields->get('ord_id')->getValue();
// or from the URL
$ord_id = (int)$_GET['ord_id'];

$data = GetLenderData($ord_id, $uid);
//$data = (array)json_decode(file_get_contents('data.json'));

$output_name = str_pad($data['ord_id'], 8, "0", STR_PAD_LEFT) . "_Lender.pdf";
$output_path = $_SERVER['DOCUMENT_ROOT'] . "\\temp";

$output_file = $output_path . "/" . $output_name;
#var_dump($output_file);die();

$writer = new SetaPDF_Core_Writer_File($output_file);
$document->setWriter($writer);

// remove save button
$acroForm = $document->getCatalog()->getAcroForm();
$terminalFields = $acroForm->getTerminalFieldsObjects();
$saveObject = null;
foreach ($terminalFields AS $fieldObject) {
    $name = SetaPDF_Core_Document_Catalog_AcroForm::resolveFieldName($fieldObject->ensure());
    if ($name !== 'SAVE') {
        continue;
    }

    $saveObject = $fieldObject;
    break;
}

if ($saveObject) {
    $page = $document->getCatalog()->getPages()->getPageByAnnotation($saveObject);
    $acroFormArray = $acroForm->getFieldsArray();
    $acroFormArray->offsetUnset($acroFormArray->indexOf($saveObject));
    $annotationArray = $page->getAnnotations()->getArray();
    $annotationArray->offsetUnset($annotationArray->indexOf($saveObject));
}

// flatten all, but hidden, fields
$fieldNames = $fields->getNames();
foreach ($fieldNames AS $fieldName) {
    $field = $fields->get($fieldName);
    // @var $widget SetaPDF_Core_Document_Page_Annotation_Widget
    if ($field instanceof SetaPDF_FormFiller_Field_AbstractField) {
        $widget = $field->getAnnotation();
        if ($widget->getHiddenFlag()) {
            $field->delete();
        } else {
            $field->flatten();
        }
    } else {
        $field->flatten();
    }
}

$document->save()->finish();

$writer2 = new SetaPDF_Core_Writer_Http('saved.pdf');
$document2 = new SetaPDF_Core_Document($writer2);
$pages = $document2->getCatalog()->getPages();
$pages->create('a4');

$action = new SetaPDF_Core_Document_Action_JavaScript('this.dirty = false;app.alert("Thanks! Form submitted!");this.closeDoc(true);');
$document2->getCatalog()->setOpenAction($action);

$document2->save()->finish();

