#USAGE
```sh
<?php
    include('src/PdfToText.php');
    $pdf = new \jossmp\pdftotext\PdfToText("file.pdf");
	echo $pdf->Text; // echo nl2br($pdf->Text);
```