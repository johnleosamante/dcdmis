<?php
require_once(__DIR__ . '/navigation.php');

$allRows = connection()->query(
    'SELECT * FROM rcppe_items ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$search = trim((string) ($_GET['q'] ?? ''));
$locationFilter = trim((string) ($_GET['location'] ?? ''));
$personFilter = trim((string) ($_GET['person'] ?? ''));

$locations = [];
$persons = [];
$articles = [];
foreach ($allRows as $row) {
    $rowLocation = trim((string) $row['location']);
    $rowPerson = trim((string) $row['accountable_person']);
    $rowArticle = trim((string) $row['article']);
    if ($rowLocation !== '') {
        $locations[$rowLocation] = true;
    }
    if ($rowPerson !== '') {
        $persons[$rowPerson] = true;
    }
    if ($rowArticle !== '') {
        $articles[$rowArticle] = true;
    }
}
$locations = array_keys($locations);
$persons = array_keys($persons);
$articles = array_keys($articles);
usort($locations, 'strnatcasecmp');
usort($persons, 'strnatcasecmp');
usort($articles, 'strnatcasecmp');

$rcppeDraft = [
    'article' => trim($_POST['article'] ?? ''),
    'description' => trim($_POST['description'] ?? ''),
    'property_number' => trim($_POST['property_number'] ?? ''),
    'unit' => trim($_POST['unit'] ?? ''),
    'unit_value' => (float) ($_POST['unit_value'] ?? 0),
    'bal_per_card' => (int) ($_POST['bal_per_card'] ?? 0),
    'on_hand_count' => (int) ($_POST['on_hand_count'] ?? 0),
    'shortage' => (int) ($_POST['shortage'] ?? 0),
    'location' => trim($_POST['location'] ?? ''),
    'accountable_person' => trim($_POST['accountable_person'] ?? ''),
    'remarks' => trim($_POST['remarks'] ?? ''),
    'sort_order' => (int) ($_POST['sort_order'] ?? 0),
];
$openRcppeModal = isset($_POST['save-rcppe']);

$rows = array_values(array_filter($allRows, static function (array $row) use ($search, $locationFilter, $personFilter): bool {
    if ($locationFilter !== '' && (string) $row['location'] !== $locationFilter) {
        return false;
    }
    if ($personFilter !== '' && (string) $row['accountable_person'] !== $personFilter) {
        return false;
    }
    if ($search !== '') {
        $haystack = implode(' ', [
            $row['article'],
            $row['description'],
            $row['property_number'],
            $row['location'],
            $row['accountable_person'],
            $row['remarks'],
        ]);
        if (mb_stripos($haystack, $search) === false) {
            return false;
        }
    }

    return true;
}));

$totalRecords = count($rows);
$totalValue = 0.0;
$totalBal = 0;
$totalOnHand = 0;
$totalShortage = 0;
foreach ($rows as $row) {
    $totalValue += (float) $row['unit_value'];
    $totalBal += (int) $row['bal_per_card'];
    $totalOnHand += (int) $row['on_hand_count'];
    $totalShortage += (int) $row['shortage'];
}

$hasFilter = $search !== '' || $locationFilter !== '' || $personFilter !== '';

$reportAsOfParam = trim((string) ($_GET['as_of'] ?? ''));
$reportAsOfTime = $reportAsOfParam !== '' ? strtotime($reportAsOfParam) : time();
$reportAsOf = $reportAsOfTime !== false ? date('F j, Y', $reportAsOfTime) : date('F j, Y');

messageAlert($showAlert ?? false, $message ?? '', $success ?? true);
contentTitle('RCPPE');
imsNav('rcppe');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
	<div class="text-muted small">
		Showing <strong><?= number_format($totalRecords) ?></strong> of <strong><?= number_format(count($allRows)) ?></strong> record(s)
		<?php if ($locationFilter !== ''): ?> · <?= e($locationFilter) ?><?php endif; ?>
		<?php if ($personFilter !== ''): ?> · <?= e($personFilter) ?><?php endif; ?>
		<?php if ($search !== ''): ?> · matching “<?= e($search) ?>”<?php endif; ?>
	</div>
	<?php if (imsIsStaff()): ?>
		<button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#rcppeModal"><i class="fas fa-plus"></i> Add record</button>
	<?php endif; ?>
</div>

<form method="get" class="card shadow mb-4"><?= imsEmbedInput() ?>
	<input type="hidden" name="v" value="<?= e(cipher('RCPPE')) ?>">
	<div class="card-body pb-2">
		<div class="form-row align-items-end flex-nowrap rcppe-filter-row">
			<div class="form-group col-4 mb-2">
				<label class="small mb-1 text-nowrap" for="rcppe-search">Search</label>
				<div class="input-group input-group-sm">
					<div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
					<input class="form-control" type="search" id="rcppe-search" name="q" value="<?= e($search) ?>" placeholder="Article, description, location, accountable person…">
				</div>
			</div>
			<div class="form-group col-3 mb-2">
				<label class="small mb-1 text-nowrap" for="rcppe-location">Location</label>
				<select class="form-control form-control-sm" id="rcppe-location" name="location">
					<option value="">All locations</option>
					<?php foreach ($locations as $location): ?>
						<option value="<?= e($location) ?>"<?= $location === $locationFilter ? ' selected' : '' ?>><?= e($location) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="form-group col-3 mb-2">
				<label class="small mb-1 text-nowrap" for="rcppe-person">Accountable Person</label>
				<select class="form-control form-control-sm" id="rcppe-person" name="person">
					<option value="">All accountable persons</option>
					<?php foreach ($persons as $person): ?>
						<option value="<?= e($person) ?>"<?= $person === $personFilter ? ' selected' : '' ?>><?= e($person) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="form-group col-2 mb-2">
				<button class="btn btn-secondary btn-sm btn-block" type="button" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
				<button class="btn btn-primary btn-sm btn-block" type="submit"><i class="fas fa-filter"></i> Apply</button>
				<?php if ($hasFilter): ?>
					<a class="btn btn-outline-secondary btn-sm btn-block" href="<?= imsUri('RCPPE') ?>"><i class="fas fa-times"></i> Clear</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</form>

<div class="card shadow mb-4">
	<div class="card-header"><strong>Report on the Physical Count of Property, Plant and Equipment</strong></div>
	<div class="card-body">
		<?php if (!$rows): ?>
			<p class="text-center text-muted my-4 mb-0">No records match the selected filters.</p>
		<?php else: ?>
		<div class="table-responsive rcppe-table-responsive">
			<table class="table table-sm table-hover table-bordered rcppe-table" id="rcppe-table">
				<colgroup>
					<col style="width:7%">
					<col style="width:18%">
					<col style="width:11%">
					<col style="width:5%">
					<col style="width:9%">
					<col style="width:9%">
					<col style="width:9%">
					<col style="width:8%">
					<col style="width:11%">
					<col style="width:22%">
				</colgroup>
				<thead class="thead-light">
					<tr>
						<th>Article</th>
						<th>Description</th>
						<th>Property Number</th>
						<th>Unit</th>
						<th class="text-right">Unit Value</th>
						<th class="text-right">Bal. Per Card (Qty)</th>
						<th class="text-right">On Hand Count (Qty)</th>
						<th class="text-right">Shortage (Qty.)</th>
						<th>LOCATION</th>
						<th>Accountable Person (Remarks, State whereabouts, conditions, etc.)</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($rows as $row): ?>
					<tr>
						<td><?= e($row['article']) ?></td>
						<td><?= e($row['description']) ?></td>
						<td class="text-nowrap"><?= $row['property_number'] !== '' ? e($row['property_number']) : '<span class="text-muted">&mdash;</span>' ?></td>
						<td><?= e($row['unit']) ?></td>
						<td class="text-right text-nowrap">&#8369;<?= number_format((float) $row['unit_value'], 2) ?></td>
						<td class="text-right"><?= number_format((int) $row['bal_per_card']) ?></td>
						<td class="text-right"><?= number_format((int) $row['on_hand_count']) ?></td>
						<td class="text-right"><?= number_format((int) $row['shortage']) ?></td>
						<td class="text-nowrap"><?= e($row['location']) ?></td>
						<td>
							<?= e($row['accountable_person']) ?>
							<?php if ($row['remarks'] !== ''): ?>
								<div class="small text-muted"><?= e($row['remarks']) ?></div>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot class="thead-light font-weight-bold">
					<tr>
						<td colspan="4" class="text-right">Total</td>
						<td class="text-right text-nowrap">&#8369;<?= number_format($totalValue, 2) ?></td>
						<td class="text-right"><?= number_format($totalBal) ?></td>
						<td class="text-right"><?= number_format($totalOnHand) ?></td>
						<td class="text-right"><?= number_format($totalShortage) ?></td>
						<td colspan="2"></td>
					</tr>
				</tfoot>
			</table>
		</div>
		<?php endif; ?>
	</div>
</div>

<datalist id="rcppe-article-list">
	<?php foreach ($articles as $article): ?><option value="<?= e($article) ?>"><?php endforeach; ?>
</datalist>
<datalist id="rcppe-location-list">
	<?php foreach ($locations as $location): ?><option value="<?= e($location) ?>"><?php endforeach; ?>
</datalist>
<datalist id="rcppe-person-list">
	<?php foreach ($persons as $person): ?><option value="<?= e($person) ?>"><?php endforeach; ?>
</datalist>

<div class="modal fade" id="rcppeModal" tabindex="-1" role="dialog" aria-labelledby="rcppeModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<form method="post">
				<?= csrf_field(); ?>
				<div class="modal-header">
					<h5 class="modal-title" id="rcppeModalLabel"><i class="fas fa-building"></i> New RCPPE record</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
				</div>
				<div class="modal-body">
					<div class="form-row">
						<div class="form-group col-md-6">
							<label>Article <span class="text-danger">*</span></label>
							<input class="form-control" name="article" list="rcppe-article-list" required autocomplete="off" value="<?= e($rcppeDraft['article']) ?>" placeholder="e.g., Building">
						</div>
						<div class="form-group col-md-6">
							<label>Property Number</label>
							<input class="form-control" name="property_number" autocomplete="off" value="<?= e($rcppeDraft['property_number']) ?>">
						</div>
					</div>
					<div class="form-group">
						<label>Description <span class="text-danger">*</span></label>
						<input class="form-control" name="description" required autocomplete="off" value="<?= e($rcppeDraft['description']) ?>" placeholder="Description of the property">
					</div>
					<div class="form-row">
						<div class="form-group col-md-4">
							<label>Unit</label>
							<input class="form-control" name="unit" autocomplete="off" value="<?= e($rcppeDraft['unit']) ?>" placeholder="e.g., unit, sq.m.">
						</div>
						<div class="form-group col-md-4">
							<label>Unit Value</label>
							<div class="input-group">
								<div class="input-group-prepend"><span class="input-group-text">&#8369;</span></div>
								<input class="form-control" type="number" min="0" step="0.01" name="unit_value" value="<?= e($rcppeDraft['unit_value']) ?>">
							</div>
						</div>
						<div class="form-group col-md-4">
							<label>Sort Order</label>
							<input class="form-control" type="number" min="0" step="1" name="sort_order" value="<?= (int) $rcppeDraft['sort_order'] ?>">
						</div>
					</div>
					<div class="form-row">
						<div class="form-group col-md-4">
							<label>Bal. Per Card (Qty)</label>
							<input class="form-control" type="number" min="0" step="1" name="bal_per_card" value="<?= (int) $rcppeDraft['bal_per_card'] ?>">
						</div>
						<div class="form-group col-md-4">
							<label>On Hand Count (Qty)</label>
							<input class="form-control" type="number" min="0" step="1" name="on_hand_count" value="<?= (int) $rcppeDraft['on_hand_count'] ?>">
						</div>
						<div class="form-group col-md-4">
							<label>Shortage (Qty.)</label>
							<input class="form-control" type="number" min="0" step="1" name="shortage" value="<?= (int) $rcppeDraft['shortage'] ?>">
						</div>
					</div>
					<div class="form-row">
						<div class="form-group col-md-6">
							<label>Location</label>
							<input class="form-control" name="location" list="rcppe-location-list" autocomplete="off" value="<?= e($rcppeDraft['location']) ?>">
						</div>
						<div class="form-group col-md-6">
							<label>Accountable Person</label>
							<input class="form-control" name="accountable_person" list="rcppe-person-list" autocomplete="off" value="<?= e($rcppeDraft['accountable_person']) ?>">
						</div>
					</div>
					<div class="form-group mb-0">
						<label>Remarks <span class="text-muted small">(state whereabouts, conditions, etc.)</span></label>
						<textarea class="form-control" name="remarks" rows="2"><?= e($rcppeDraft['remarks']) ?></textarea>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
					<button class="btn btn-primary" type="submit" name="save-rcppe"><i class="fas fa-save"></i> Save record</button>
				</div>
			</form>
		</div>
	</div>
</div>

<div class="rcppe-print-sheet">
	<div class="rcppe-letterhead">
		<img class="rcppe-letterhead-logo" src="<?= uri() ?>/ims/image/DipLogo.png" alt="DepEd Dipolog City logo">
		<div class="rcppe-letterhead-text">
			<div>Republic of the Philippines</div>
			<div class="font-weight-bold">DEPARTMENT OF EDUCATION</div>
			<div>Region IX &middot; Zamboanga Peninsula</div>
			<div class="font-weight-bold">DIVISION OF CITY SCHOOLS</div>
			<div>Dipolog City</div>
		</div>
		<img class="rcppe-letterhead-logo rcppe-letterhead-logo-right" src="<?= uri() ?>/ims/image/DepEd.png" alt="Department of Education logo">
	</div>

	<div class="rcppe-print-title">
		<div>REPORT ON PHYSICAL COUNT OF PROPERTY, PLANT AND EQUIPMENT</div>
		<div class="font-weight-bold">BUILDING</div>
		<div>As of <?= e($reportAsOf) ?></div>
	</div>

	<table class="rcppe-print-meta">
		<tr>
			<td class="rcppe-meta-label">Accountable Officer:</td>
			<td>MA. LIZA R. TABILON EdD, CESO V</td>
			<td class="rcppe-meta-label">Official Designation:</td>
			<td>Schools Division Superintendent</td>
		</tr>
		<tr>
			<td class="rcppe-meta-label">Agency:</td>
			<td>DepEd Dipolog City Schools Division</td>
			<td class="rcppe-meta-label">Date of Assumption:</td>
			<td>____________________</td>
		</tr>
	</table>

	<table class="rcppe-print-table">
		<colgroup>
			<col style="width:11%">
			<col style="width:24%">
			<col style="width:5%">
			<col style="width:9%">
			<col style="width:8%">
			<col style="width:8%">
			<col style="width:13%">
			<col style="width:22%">
		</colgroup>
		<thead>
			<tr>
				<th>Property Number</th>
				<th>Description</th>
				<th>Unit</th>
				<th>Bal. per Card</th>
				<th>On Hand</th>
				<th>Shortage</th>
				<th>Location</th>
				<th>Accountable Person (Remarks, State whereabouts, conditions, etc.)</th>
			</tr>
		</thead>
		<tbody>
			<?php if (!$rows): ?>
				<tr><td colspan="8" class="text-center">No records match the selected filters.</td></tr>
			<?php endif; ?>
			<?php foreach ($rows as $row): ?>
				<tr>
					<td><?= e($row['property_number'] !== '' ? $row['property_number'] : '&mdash;') ?></td>
					<td><?= e(trim((string) $row['article'] . ' ' . (string) $row['description'])) ?></td>
					<td><?= e($row['unit']) ?></td>
					<td class="text-center"><?= number_format((int) $row['bal_per_card']) ?></td>
					<td class="text-center"><?= number_format((int) $row['on_hand_count']) ?></td>
					<td class="text-center"><?= number_format((int) $row['shortage']) ?></td>
					<td><?= e($row['location']) ?></td>
					<td>
						<?= e($row['accountable_person']) ?>
						<?php if ((string) $row['remarks'] !== ''): ?>
							<div><?= e($row['remarks']) ?></div>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
		<tfoot>
			<tr>
				<td colspan="3" class="text-right font-weight-bold">Total</td>
				<td class="text-center"><?= number_format($totalBal) ?></td>
				<td class="text-center"><?= number_format($totalOnHand) ?></td>
				<td class="text-center"><?= number_format($totalShortage) ?></td>
				<td colspan="2"></td>
			</tr>
		</tfoot>
	</table>

	<div class="rcppe-print-signatories">
		<div>
			<div>Certified Correct:</div>
			<div class="rcppe-sig-line">&nbsp;</div>
			<div>Inventory Committee Chair</div>
		</div>
		<div>
			<div>Verified by:</div>
			<div class="rcppe-sig-line">&nbsp;</div>
			<div>Signature over Printed Name of COA Representative</div>
		</div>
		<div>
			<div>Approved by:</div>
			<div class="rcppe-sig-name">MA. LIZA R. TABILON EdD, CESO V</div>
			<div>Division Superintendent / Accountable Officer</div>
		</div>
	</div>
</div>

<style>
.rcppe-filter-row { flex-wrap: nowrap; }
.rcppe-filter-row > .form-group { min-width: 0; }
.rcppe-filter-row .input-group,
.rcppe-filter-row .form-control { min-width: 0; width: 100%; }
.rcppe-filter-row .input-group { flex-wrap: nowrap; }
.rcppe-filter-row label { overflow: hidden; text-overflow: ellipsis; }
.rcppe-table-responsive { overflow: visible !important; }
.rcppe-table { width: 100%; table-layout: fixed; }
.rcppe-table th, .rcppe-table td { white-space: normal !important; vertical-align: top; overflow-wrap: anywhere; word-break: break-word; }
.rcppe-print-sheet { display: none; }
@media print {
	@page { size: A4 landscape; margin: 10mm; }
	.container-fluid > *:not(.rcppe-print-sheet) { display: none !important; }
	#content-wrapper, #content, .container-fluid { margin: 0 !important; padding: 0 !important; width: 100% !important; }
	.rcppe-print-sheet {
		display: block !important;
		color: #000;
		font-family: Arial, sans-serif;
		font-size: 9pt;
	}
	.rcppe-letterhead { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 6mm; text-align: center; line-height: 1.25; margin-bottom: 6mm; }
	.rcppe-letterhead-text { grid-column: 2; text-align: center; }
	.rcppe-letterhead-logo { grid-column: 1; justify-self: start; width: 24mm; height: auto; margin: .5in; }
	.rcppe-letterhead-logo-right { grid-column: 3; justify-self: end; width: auto; height: 24mm; }
	.rcppe-print-title { text-align: center; margin-bottom: 5mm; }
	.rcppe-print-title > div:first-child { font-size: 10pt; }
	.rcppe-print-title > div:nth-child(2) { font-size: 11pt; }
	.rcppe-print-meta { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
	.rcppe-print-meta td { padding: 1px 3px; vertical-align: top; }
	.rcppe-meta-label { font-weight: bold; white-space: nowrap; }
	.rcppe-print-table { width: 100%; table-layout: fixed; border-collapse: collapse; font-size: 8pt; }
	.rcppe-print-table th, .rcppe-print-table td { border: 1px solid #000; padding: 3px 4px; vertical-align: top; overflow-wrap: anywhere; word-break: break-word; }
	.rcppe-print-table th { text-align: center; text-transform: uppercase; background: #f2f2f2; }
	.rcppe-print-table thead { display: table-header-group; }
	.rcppe-print-table tr { page-break-inside: avoid; }
	.rcppe-print-signatories {
		display: flex;
		justify-content: space-between;
		gap: 10mm;
		margin-top: 8mm;
		page-break-inside: avoid;
	}
	.rcppe-print-signatories > div { flex: 1; text-align: center; }
	.rcppe-sig-line { border-bottom: 1px solid #000; height: 10mm; margin: 4mm 0 2mm; }
	.rcppe-sig-name { font-weight: bold; margin: 4mm 0 2mm; }
}
</style>
<script>
(function () {
	var modal = document.getElementById('rcppeModal');
	if (!modal) return;
	var bal = modal.querySelector('[name="bal_per_card"]');
	var onHand = modal.querySelector('[name="on_hand_count"]');
	var shortage = modal.querySelector('[name="shortage"]');
	function computeShortage() {
		if (!bal || !onHand || !shortage) return;
		var balance = parseInt(bal.value, 10) || 0;
		var onHandCount = parseInt(onHand.value, 10) || 0;
		shortage.value = Math.max(0, balance - onHandCount);
	}
	if (bal) bal.addEventListener('input', computeShortage);
	if (onHand) onHand.addEventListener('input', computeShortage);
})();
</script>
<?php if ($openRcppeModal): ?>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.jQuery && jQuery.fn.modal) { jQuery('#rcppeModal').modal('show'); } });</script>
<?php endif; ?>
