<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use DateTime;
use Throwable;

class DatasetController extends Controller
{
    protected ActivityLogger $activityLogger;

    public function __construct(ActivityLogger $activityLogger)
    {
        $this->activityLogger = $activityLogger;
    }

    /**
     * Get the current organization.
     */
    private function getOrganization(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        return $organization;
    }

    /**
     * Log organization activity safely.
     */
    private function logActivity(
        string $action,
        string $description,
        array $metadata = [],
        $subject = null
    ): void {
        try {
            $this->activityLogger->log(
                $action,
                $description,
                $metadata,
                $subject
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Find a dataset belonging to the current organization.
     */
    private function findOrganizationDataset(
        $organization,
        Dataset $dataset
    ): Dataset {
        return Dataset::where('organization_id', $organization->id)
            ->where('id', $dataset->id)
            ->firstOrFail();
    }

    /**
     * Display organization datasets.
     */
    public function index(Request $request)
    {
        $organization = $this->getOrganization($request);

        $datasets = Dataset::where(
            'organization_id',
            $organization->id
        )
            ->latest()
            ->get();

        return view('datasets.index', compact(
            'datasets',
            'organization'
        ));
    }

    /**
     * Upload and process CSV.
     */
    public function store(Request $request)
    {
        $organization = $this->getOrganization($request);

        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $file = $validated['file'];

        $filePath = null;

        try {

            // Store uploaded file on the local disk.
            $filePath = $file->store('datasets', 'local');

            if (!$filePath) {
                throw new \RuntimeException(
                    'Unable to store uploaded CSV file.'
                );
            }

            // Import dataset inside a database transaction.
            $dataset = DB::transaction(function () use (
                $file,
                $filePath,
                $organization
            ) {

                $dataset = Dataset::create([
                    'organization_id' => $organization->id,

                    'name' => pathinfo(
                        $file->getClientOriginalName(),
                        PATHINFO_FILENAME
                    ),

                    'original_filename' => $file->getClientOriginalName(),

                    'file_path' => $filePath,

                    'file_type' => 'csv',

                    'status' => 'processing',

                    'row_count' => 0,
                ]);

                // Open stored CSV file.
                $handle = fopen(
                    Storage::disk('local')->path($filePath),
                    'r'
                );

                if ($handle === false) {
                    throw new \RuntimeException(
                        'Unable to read uploaded CSV file.'
                    );
                }

                try {

                    // Find first non-empty line.
                    $firstLine = false;

                    while (($line = fgets($handle)) !== false) {

                        if (trim($line) !== '') {
                            $firstLine = $line;
                            break;
                        }
                    }

                    if ($firstLine === false) {
                        throw new \RuntimeException(
                            'CSV file is empty.'
                        );
                    }

                    // Detect CSV delimiter.
                    $delimiters = [
                        ',' => substr_count($firstLine, ','),
                        ';' => substr_count($firstLine, ';'),
                        "\t" => substr_count($firstLine, "\t"),
                    ];

                    $delimiter = array_search(
                        max($delimiters),
                        $delimiters,
                        true
                    );

                    if (
                        $delimiter === false ||
                        max($delimiters) === 0
                    ) {
                        throw new \RuntimeException(
                            'Unable to detect CSV delimiter.'
                        );
                    }

                    rewind($handle);

                    // Read CSV headings.
                    $headers = false;

                    while (($csvRow = fgetcsv(
                        $handle,
                        0,
                        $delimiter,
                        '"',
                        ''
                    )) !== false) {

                        if (
                            count($csvRow) === 1 &&
                            trim($csvRow[0]) === ''
                        ) {
                            continue;
                        }

                        $headers = $csvRow;

                        break;
                    }

                    if (!$headers) {
                        throw new \RuntimeException(
                            'CSV headings are missing.'
                        );
                    }

                    // Clean CSV headings.
                    $headers = array_map(function ($header) {

                        $header = preg_replace(
                            '/^\xEF\xBB\xBF/',
                            '',
                            $header
                        );

                        return strtolower(
                            trim($header, " \t\n\r\0\x0B\"'")
                        );

                    }, $headers);

                    // Required CSV columns.
                    $requiredHeaders = [
                        'sale_date',
                        'product_name',
                        'category',
                        'quantity',
                        'unit_price',
                        'cost_amount',
                        'customer_id',
                        'customer_name',
                    ];

                    // Prevent duplicate headings.
                    if (
                        count($headers) !== count(array_unique($headers))
                    ) {
                        throw new \RuntimeException(
                            'CSV contains duplicate column headings.'
                        );
                    }

                    // Check required columns.
                    $missingHeaders = array_diff(
                        $requiredHeaders,
                        $headers
                    );

                    if (!empty($missingHeaders)) {
                        throw new \RuntimeException(
                            'Missing columns: ' .
                            implode(', ', $missingHeaders)
                        );
                    }

                    // Import CSV records.
                    $rowCount = 0;

                    $skippedRows = 0;

                    $sourceRow = 1;

                    while (($row = fgetcsv(
                        $handle,
                        0,
                        $delimiter,
                        '"',
                        ''
                    )) !== false) {

                        $sourceRow++;

                        // Skip empty rows.
                        if (
                            count($row) === 1 &&
                            trim($row[0]) === ''
                        ) {
                            continue;
                        }

                        // Check column count.
                        if (count($row) !== count($headers)) {
                            $skippedRows++;
                            continue;
                        }

                        $data = array_combine($headers, $row);

                        if ($data === false) {
                            $skippedRows++;
                            continue;
                        }

                        // Validate numeric fields.
                        if (
                            !is_numeric($data['quantity']) ||
                            !is_numeric($data['unit_price']) ||
                            !is_numeric($data['cost_amount'])
                        ) {
                            $skippedRows++;
                            continue;
                        }

                        // Quantity must be a positive whole number.
                        $quantityValue = filter_var(
                            trim($data['quantity']),
                            FILTER_VALIDATE_INT
                        );

                        if (
                            $quantityValue === false ||
                            $quantityValue <= 0
                        ) {
                            $skippedRows++;
                            continue;
                        }

                        $quantity = (int) $quantityValue;

                        $unitPrice = (float) $data['unit_price'];

                        $costAmount = (float) $data['cost_amount'];

                        // Validate amounts.
                        if (
                            !is_finite($unitPrice) ||
                            !is_finite($costAmount) ||
                            $unitPrice < 0 ||
                            $costAmount < 0
                        ) {
                            $skippedRows++;
                            continue;
                        }

                        // Validate sale date.
                        $saleDate = trim($data['sale_date']);

                        $date = DateTime::createFromFormat(
                            '!Y-m-d',
                            $saleDate
                        );

                        if (
                            !$date ||
                            $date->format('Y-m-d') !== $saleDate
                        ) {
                            $skippedRows++;
                            continue;
                        }

                        // Validate customer information.
                        $customerId = trim($data['customer_id']);

                        $customerName = trim($data['customer_name']);

                        if (
                            $customerId === '' ||
                            $customerName === ''
                        ) {
                            $skippedRows++;
                            continue;
                        }

                        // Validate product name.
                        $productName = trim($data['product_name']);

                        if ($productName === '') {
                            $skippedRows++;
                            continue;
                        }

                        $category = trim($data['category']);

                        // Calculate revenue and profit.
                        $totalAmount = $quantity * $unitPrice;

                        $profit = $totalAmount - $costAmount;

                        // Insert sales record.
                        SalesRecord::create([

                            'dataset_id' => $dataset->id,

                            'customer_id' => $customerId,

                            'customer_name' => $customerName,

                            'sale_date' => $date->format('Y-m-d'),

                            'product_name' => $productName,

                            'category' => $category,

                            'quantity' => $quantity,

                            'unit_price' => $unitPrice,

                            'total_amount' => $totalAmount,

                            'cost_amount' => $costAmount,

                            'profit' => $profit,

                            'source_row' => $sourceRow,

                        ]);

                        $rowCount++;
                    }

                    // Ensure at least one valid record exists.
                    if ($rowCount === 0) {
                        throw new \RuntimeException(
                            'No valid sales records found in CSV.'
                        );
                    }

                    // Mark dataset import as completed.
                    $dataset->update([

                        'status' => 'completed',

                        'row_count' => $rowCount,

                    ]);

                    return [
                        'dataset' => $dataset,
                        'skipped_rows' => $skippedRows,
                    ];

                } finally {

                    fclose($handle);

                }

            });

            $dataset = $dataset['dataset'];

            $skippedRows = $dataset['skipped_rows'] ?? 0;

        } catch (Throwable $e) {

            // Remove uploaded file after failed import.
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }

            // Log technical details for debugging.
            report($e);

            // Log import failure activity.
            $this->logActivity(
                'dataset_import_failed',
                'CSV dataset import failed.',
                [
                    'filename' => $file->getClientOriginalName(),
                ]
            );

            // Do not expose internal exception messages.
            return back()->with(
                'error',
                'CSV import failed. Please check the file format, required columns and data, then try again.'
            );
        }

        // Log successful upload.
        $this->logActivity(
            'dataset_upload',
            'Dataset uploaded successfully.',
            [
                'filename' => $dataset->original_filename,

                'row_count' => $dataset->row_count,

                'dataset_id' => $dataset->id,

                'skipped_rows' => $skippedRows,
            ],
            $dataset
        );

        $message = 'CSV uploaded successfully!';

        if ($skippedRows > 0) {
            $message .= " {$skippedRows} invalid rows were skipped.";
        }

        return redirect()
            ->route('datasets.index')
            ->with('success', $message);
    }

    /**
     * Rename or update dataset.
     */
    public function update(Request $request, Dataset $dataset)
    {
        $organization = $this->getOrganization($request);

        // Verify dataset ownership.
        $dataset = $this->findOrganizationDataset(
            $organization,
            $dataset
        );

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $oldName = $dataset->name;

        $newName = trim($validated['name']);

        $dataset->update([
            'name' => $newName,
        ]);

        $this->logActivity(
            'dataset_updated',
            'Dataset name updated.',
            [
                'dataset_id' => $dataset->id,

                'old_name' => $oldName,

                'new_name' => $newName,
            ],
            $dataset
        );

        return back()->with(
            'success',
            'Dataset updated successfully.'
        );
    }

    /**
     * Delete dataset and its sales records.
     */
    public function destroy(Request $request, Dataset $dataset)
    {
        $organization = $this->getOrganization($request);

        // Verify dataset ownership.
        $dataset = $this->findOrganizationDataset(
            $organization,
            $dataset
        );

        $datasetId = $dataset->id;

        $datasetName = $dataset->name;

        $filePath = $dataset->file_path;

        // Delete database records transactionally.
        DB::transaction(function () use ($dataset) {

            SalesRecord::where(
                'dataset_id',
                $dataset->id
            )->delete();

            $dataset->delete();

        });

        // Delete physical CSV file.
        if ($filePath) {
            Storage::disk('local')->delete($filePath);
        }

        // Log deletion.
        $this->logActivity(
            'dataset_deleted',
            'Dataset deleted from the organization.',
            [
                'dataset_id' => $datasetId,

                'dataset_name' => $datasetName,
            ]
        );

        return redirect()
            ->route('datasets.index')
            ->with('success', 'Dataset deleted successfully.');
    }
}
