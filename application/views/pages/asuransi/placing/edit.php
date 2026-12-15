<!-- asuransi/placing/edit.php -->
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Drafting</h2>
				<p class="page-title">Edit Placing Slip: <?= htmlspecialchars($placing['placing_no']) ?></p>
			</div>
		</div>
	</div>
</div>

<div class="page-body">
	<div class="container-fluid">
		<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger alert-dismissible fade show" role="alert">
				<?= $this->session->flashdata('error') ?>
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">×</span>
				</button>
			</div>
		<?php endif; ?>

		<?php if ($placing['status'] === 'approved'): ?>
			<div class="alert alert-warning" role="alert">
				<strong>Perhatian:</strong> placing ini sudah berstatus <strong>Disetujui</strong>. Menyimpan perubahan akan mengembalikan statusnya ke
				<strong>Diajukan</strong> dan underwriter harus mengesahkan ulang rate (item dan perluasan). Rate, premi, dan total yang lama (termasuk rate perluasan) dikosongkan sampai disahkan ulang.
			</div>
		<?php endif; ?>

		<form action="<?= base_url('asuransi/placing/update/' . $placing['id']) ?>" method="POST" id="form-placing"
			<?= $placing['status'] === 'approved' ? 'onsubmit="return confirm(\'Placing sudah disetujui. Perubahan akan mengembalikan status ke Diajukan dan rate harus disahkan ulang. Lanjutkan?\')"' : '' ?>>
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="row row-cards">
				<div class="col-md-6">
					<div class="card" style="min-height: 380px;">
						<div class="card-header">
							<h5 class="card-title">Informasi Tertanggung & Penanggung</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Pilih Klien / Nasabah</label>
								<select name="client_id" class="form-control font-weight-bold select2" required>
									<option value="">-- Pilih Akun Nasabah Terdaftar --</option>
									<?php foreach ($clients as $c): ?>
										<option value="<?= $c['id'] ?>" <?= ($placing['client_id'] == $c['id']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Account Officer / Marketing (AO)</label>
								<select name="marketing_id" class="form-control select2" required>
									<option value="">-- Pilih Marketing / AO --</option>
									<?php if (!empty($marketings)): ?>
										<?php foreach ($marketings as $m): ?>
											<option value="<?= $m['id'] ?>" <?= ($placing['marketing_id'] == $m['id']) ? 'selected' : '' ?>>
												<?= htmlspecialchars($m['nama'] ?? $m['name']) ?> <?= !empty($m['code']) ? '(' . htmlspecialchars($m['code']) . ')' : '' ?>
											</option>
										<?php endforeach; ?>
									<?php endif; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Atas Nama Jaminan Tambahan (QQ Name)</label>
								<input type="text" name="insured_name_qq" class="form-control" value="<?= htmlspecialchars($placing['insured_name_qq'] ?? '') ?>" placeholder="e.g. PT Bank Mandiri (Persero) Tbk">
							</div>

							<div class="mb-3">
								<label class="form-label">Alamat Jaminan Tambahan (QQ Address)</label>
								<textarea name="insured_address_qq" id="insured_address_qq" class="form-control" rows="2" placeholder="Alamat lengkap lokasi/kantor QQ"><?= htmlspecialchars($placing['insured_address_qq'] ?? '') ?></textarea>
							</div>

							<div class="mb-3">
								<label class="form-label required">Perusahaan Perasuransian Partner (Target Insurer)</label>
								<select name="insurer_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Asuransi Penanggung Resmi OJK --</option>
									<?php foreach ($insurers as $ins): ?>
										<option value="<?= $ins['id'] ?>" <?= ($placing['insurer_name'] === $ins['name']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($ins['name']) ?> (<?= htmlspecialchars($ins['code']) ?>)
										</option>
									<?php endforeach; ?>
								</select>
							</div>

						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="card" style="min-height: 380px;">
						<div class="card-header">
							<h5 class="card-title">Parameter Masa Berlaku & Jenis Risiko</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Jenis Jaminan Utama (Type of Cover)</label>
								<select name="type_of_cover_id" id="type_of_cover_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Jenis Jaminan / Produk Asuransi --</option>
									<?php foreach ($type_of_covers as $cov): ?>
										<option value="<?= $cov['id'] ?>" data-name="<?= htmlspecialchars($cov['name']) ?>" data-requires-occupancy="<?= (int) ($cov['requires_occupancy'] ?? 0) ?>" data-scheme="<?= htmlspecialchars($cov['tariff_scheme'] ?? 'none') ?>" <?= ($placing['type_of_cover'] === $cov['name']) ? 'selected' : '' ?>>
											<?= htmlspecialchars($cov['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Perluasan Jaminan Utama (Extended Type of Cover)</label>
								<select name="extended_type_of_cover" class="form-control select2">
									<option value="">-- Tidak Ada Perluasan --</option>
									<option value="Business Interruption (BI / Loss of Profits)" <?= ($placing['extended_type_of_cover'] === 'Business Interruption (BI / Loss of Profits)') ? 'selected' : '' ?>>Business Interruption (BI / Loss of Profits)</option>
									<option value="Others" <?= ($placing['extended_type_of_cover'] === 'Others') ? 'selected' : '' ?>>Others (Perluasan Lainnya)</option>
								</select>
							</div>

							<div class="mb-3" id="usd-rate-wrap" style="display:none">
								<label class="form-label required">Kurs Acuan USD (IDR per 1 USD)</label>
								<input type="text" name="usd_rate" id="usd_rate" class="form-control text-end input-money" data-fmt="id" placeholder="mis. 16.250,00" value="<?= !empty($placing['usd_rate']) ? format_money($placing['usd_rate'], 'IDR') : '' ?>">
								<small class="text-muted">Dipakai menentukan pita nilai pertanggungan OJK (deductible &amp; minimum hari BI). Bukan kurs transaksi.</small>
							</div>

							<div class="mb-3" id="motor-cover-wrap" style="display:none">
								<label class="form-label required">Jenis Pertanggungan Kendaraan</label>
								<select name="motor_cover_type" id="motor_cover_type" class="form-control">
									<option value="">-- Pilih --</option>
									<option value="comprehensive" <?= (($placing['motor_cover_type'] ?? '') === 'comprehensive') ? 'selected' : '' ?>>Comprehensive</option>
									<option value="tlo" <?= (($placing['motor_cover_type'] ?? '') === 'tlo') ? 'selected' : '' ?>>Total Loss Only (TLO)</option>
								</select>
								<small class="text-muted">Menentukan rentang tarif gempa bumi OJK kendaraan bermotor.</small>
							</div>

							<div class="mb-3">
								<label class="form-label required">Mata Uang Transaksi (Currency)</label>
								<select name="currency" class="form-control font-weight-bold select2" required>
									<option value="IDR" <?= ($placing['currency'] === 'IDR') ? 'selected' : '' ?>>Rupiah (IDR)</option>
									<option value="USD" <?= ($placing['currency'] === 'USD') ? 'selected' : '' ?>>US Dollar (USD)</option>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Estimasi Komisi Pialang / Brokerage Fee (%)</label>
								<div class="input-group">
									<input type="number" step="any" min="0" max="100" name="brokerage_fee_percentage" class="form-control font-weight-bold text-right" value="<?= htmlspecialchars($placing['brokerage_fee_percentage'] ?? '20.00') ?>" required>
									<span class="input-group-text">%</span>
								</div>
								<small class="text-muted">Dapat disesuaikan jika terdapat kesepakatan revisi komisi khusus dengan asuransi.</small>
							</div>

							<?php $isTba = empty($placing['period_start']) || empty($placing['period_end']); ?>
							<div class="row">
								<div class="col-12 mb-2">
									<label class="form-label required">Pilihan Skema Periode</label>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_tba" value="tba" <?= $isTba ? 'checked="checked"' : '' ?>>
										<label class="form-check-label" for="period_tba">TBA (To Be Advised)</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_fixed" value="periode" <?= !$isTba ? 'checked="checked"' : '' ?>>
										<label class="form-check-label" for="period_fixed">Periode Tetap</label>
									</div>
								</div>
							</div>

							<div class="row">
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Mulai (Period Start)</label>
										<input type="date" name="period_start" class="form-control" value="<?= htmlspecialchars($placing['period_start'] ?? '') ?>" <?= $isTba ? 'disabled' : 'required' ?>>
									</div>
								</div>
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Berakhir (Period End)</label>
										<input type="date" name="period_end" class="form-control" value="<?= htmlspecialchars($placing['period_end'] ?? '') ?>" <?= $isTba ? 'disabled' : 'required' ?>>
									</div>
								</div>
							</div>

						</div>
					</div>
				</div>

				<div class="col-12 mt-3">
					<div class="card">
						<div class="card-header">
							<h5 class="card-title">Daftar Klausul Perluasan & Syarat Khusus (Clauses & Extensions)</h5>
						</div>
						<div class="card-body">
							<textarea class="ckeditor" id="clauses_extensions" name="clauses_extensions" placeholder="Masukkan draf klausul atau syarat khusus"><?= htmlspecialchars($placing['clauses_extensions'] ?? '') ?></textarea>
						</div>
					</div>
				</div>

				<div class="col-12 mt-3">
					<div class="card">
						<div class="card-header justify-content-between d-flex">
							<h5 class="card-title">Perluasan Jaminan (Extended Coverage)</h5>
							<button type="button" class="btn btn-sm btn-success" id="btn-add-ext">
								<?= tabler_icon('plus') ?> Tambah Perluasan
							</button>
						</div>
						<div class="table-responsive">
							<table class="table table-sm mb-0">
								<thead class="thead-light">
									<tr>
										<th>Jenis Perluasan <small class="text-muted fw-normal">(dikelola admin)</small></th>
										<th width="300">Nilai Custom (opsional)</th>
										<th width="260">Indemnity <small class="text-muted fw-normal">(khusus BI)</small></th>
										<th width="50"></th>
									</tr>
								</thead>
								<tbody id="wrapper-extensions">
									<?php
									$extList  = $placing['extensions'] ?? [];
									$isUSDext = (($placing['currency'] ?? 'IDR') === 'USD');
									foreach ($extList as $pi => $ext):
										$customFmt = '';
										if (!empty($ext['custom_value'])) {
											$customFmt = $isUSDext
												? number_format($ext['custom_value'], 2, '.', ',')
												: number_format($ext['custom_value'], 2, ',', '.');
										}
									?>
										<tr class="ext-row">
											<td>
												<select name="extensions[<?= $pi ?>][master_extension_id]" class="form-control form-control-sm" required>
													<option value="">-- Pilih Perluasan --</option>
													<?php foreach ($extension_types as $t): ?>
														<option value="<?= (int) $t['id'] ?>" data-acc="<?= (int) $t['is_accumulated'] ?>" <?= ((int) $ext['master_extension_id'] === (int) $t['id']) ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?><?= !(int) $t['is_active'] ? ' (nonaktif)' : '' ?></option>
													<?php endforeach; ?>
												</select>
											</td>
											<td><input type="text" name="extensions[<?= $pi ?>][custom_value]" class="form-control form-control-sm input-money text-right" value="<?= $customFmt ?>" placeholder="Kosong = total TSI"></td>
											<td class="ext-indemnity-cell">
												<select name="extensions[<?= $pi ?>][indemnity_id]" class="form-control form-control-sm ext-indemnity" style="display:none">
													<option value="">-- Pilih Indemnity --</option>
													<?php foreach (($indemnity_types ?? []) as $ind): ?>
														<option value="<?= (int) $ind['id'] ?>" <?= ((int) ($ext['indemnity_id'] ?? 0) === (int) $ind['id']) ? 'selected' : '' ?>><?= htmlspecialchars($ind['name']) ?> (<?= (float) $ind['factor_1'] ?>% x <?= (float) $ind['factor_2'] ?>%)</option>
													<?php endforeach; ?>
												</select>
												<span class="text-muted ext-indemnity-na">-</span>
											</td>
											<td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-del-ext">&times;</button></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<div class="card-body py-2">
							<small class="text-muted" id="ext-empty" <?= empty($extList) ? '' : 'style="display:none"' ?>>Rate diisi underwriter saat approve rate. Nilai custom kosong = dihitung dari total TSI.</small>
						</div>
					</div>
				</div>

				<div class="col-12 mt-3">
					<div class="card">
						<div class="card-header justify-content-between d-flex">
							<h5 class="card-title">Rincian Nilai Objek & Lokasi Risiko (Placing Items)</h5>
							<button type="button" class="btn btn-sm btn-success" id="btn-add-item">
								<?= tabler_icon('plus') ?> Tambah Baris Aset
							</button>
						</div>

						<div class="card-body">
							<div class="table-responsive">
								<table class="table card-table table-vcenter text-nowrap" id="table-items">
									<thead class="thead-light text-uppercase">
										<tr>
											<th width="320">Kode Okupasi Resmi OJK<br><small class="text-muted fw-normal">Wajib untuk Fire / Property / PAR, opsional untuk produk lain</small></th>
											<th width="180">Kelas Konstruksi<br><small class="text-muted fw-normal">Opsional untuk produk non-properti</small></th>
											<th>Deskripsi Objek Jaminan (Interest Insured)</th>
											<th>Alamat Lokasi Risiko (Risk Location)</th>
											<th width="220">Nilai Pertanggungan <br>(Sum Insured)</th>
											<th width="50" class="text-center">Hapus</th>
										</tr>
									</thead>
									<tbody id="wrapper-items">
										<?php
										$isUSD = ($placing['currency'] === 'USD');
										foreach ($placing['items'] as $index => $item):
											$formattedSum = format_money($item['sum_insured'], $placing['currency'] ?? 'IDR');
										?>
											<tr class="item-row">
												<td class="align-top">
													<select name="items[<?= $index ?>][occupancy_code]" class="form-control form-control-sm fw-medium" required>
														<option value="">-- Pilih Kode Okupasi --</option>
														<?php foreach ($occupancies as $occ): ?>
															<option value="<?= $occ['code'] ?>" <?= ($item['occupancy_code'] === $occ['code']) ? 'selected' : '' ?>>
																<?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?>
															</option>
														<?php endforeach; ?>
													</select>
												</td>
												<td class="align-top">
													<select name="items[<?= $index ?>][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
														<option value="" <?= empty($item['construction_class']) ? 'selected' : '' ?>>-- Tidak Ada --</option>
														<option value="1" <?= ($item['construction_class'] == '1') ? 'selected' : '' ?>>Kelas I (Beton/Tahan Api)</option>
														<option value="2" <?= ($item['construction_class'] == '2') ? 'selected' : '' ?>>Kelas II (Semi Beton)</option>
														<option value="3" <?= ($item['construction_class'] == '3') ? 'selected' : '' ?>>Kelas III (Kayu/Panggung)</option>
													</select>
												</td>
												<td class="align-top">
													<textarea name="items[<?= $index ?>][interest_insured]" rows="2" class="form-control form-control-sm" required><?= htmlspecialchars($item['interest_insured']) ?></textarea>
												</td>
												<td class="align-top">
													<textarea name="items[<?= $index ?>][risk_location]" rows="2" class="form-control form-control-sm" required><?= htmlspecialchars($item['risk_location']) ?></textarea>
													<div class="eq-fields border-top mt-2 pt-2" style="display:none">
														<div class="small text-muted font-weight-bold mb-1">Data Tarif OJK Gempa Bumi</div>
														<select class="form-control form-control-sm mb-1 eq-province">
															<option value="">-- Provinsi --</option>
														</select>
														<select name="items[<?= $index ?>][region_id]" class="form-control form-control-sm mb-1 eq-region" data-selected="<?= (int) ($item['region_id'] ?? 0) ?>">
															<option value="">-- Kab/Kota --</option>
														</select>
														<div class="eq-class-fields">
															<select name="items[<?= $index ?>][eq_structure]" class="form-control form-control-sm mb-1 eq-structure">
																<option value="">-- Jenis Konstruksi --</option>
																<option value="steel_wood_rc" <?= (($item['eq_structure'] ?? '') === 'steel_wood_rc') ? 'selected' : '' ?>>Rangka Steel / Wood / RC (Baja, Kayu, Beton Bertulang)</option>
																<option value="others" <?= (($item['eq_structure'] ?? '') === 'others') ? 'selected' : '' ?>>Others (tanpa rangka Baja / Kayu / Beton Bertulang)</option>
															</select>
															<input type="number" min="1" max="200" name="items[<?= $index ?>][eq_floors]" class="form-control form-control-sm eq-floors" placeholder="Jumlah lantai (termasuk basement)" value="<?= !empty($item['eq_floors']) ? (int) $item['eq_floors'] : '' ?>" style="display:none">
														</div>
														<div class="small text-info eq-zone-info mt-1"></div>
													</div>
												</td>
												<td class="align-top">
													<input type="text" name="items[<?= $index ?>][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" value="<?= $formattedSum ?>" required>
												</td>
												<td class="text-center align-top">
													<?php if ($index === 0): ?>
														<span class="text-muted">—</span>
													<?php else: ?>
														<button type="button" class="btn btn-sm btn-danger btn-remove-row"><?= tabler_icon('trash') ?></button>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>

						<div class="card-footer text-right">
							<a href="<?= base_url('asuransi/placing/view/' . $placing['id']) ?>" class="btn btn-secondary">Batal</a>
							<button type="submit" class="btn btn-warning font-weight-bold">Simpan Perubahan Placing</button>
						</div>
					</div>
				</div>

			</div>
		</form>

	</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
	$(document).ready(function() {
		let rowIndex = <?= count($placing['items']) ?>;
		const iconTrash = <?= json_encode(tabler_icon('trash')) ?>;

		const occupanciesOptions = `
         <option value="">-- Pilih Kode Okupasi --</option>
         <?php foreach ($occupancies as $occ): ?>
            <option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?></option>
         <?php endforeach; ?>
      `;

		// ===== PERLUASAN JAMINAN (rate diisi underwriter saat approve rate) =====
		const extOptionsHtml = <?= json_encode('<option value="">-- Pilih Perluasan --</option>' . implode('', array_map(function ($t) {
									return '<option value="' . (int) $t['id'] . '" data-acc="' . (int) $t['is_accumulated'] . '" data-eq="' . (int) (($t['tariff_type'] ?? '') === 'earthquake') . '">' . htmlspecialchars($t['name']) . '</option>';
								}, $extension_types ?? []))) ?>;
		const indemnityOptionsHtml = <?= json_encode('<option value="">-- Pilih Indemnity --</option>' . implode('', array_map(function ($d) {
											return '<option value="' . (int) $d['id'] . '">' . htmlspecialchars($d['name']) . ' (' . (float) $d['factor_1'] . '% x ' . (float) $d['factor_2'] . '%)</option>';
										}, $indemnity_types ?? []))) ?>;
		let extIdx = <?= count($placing['extensions'] ?? []) ?>;

		$('#btn-add-ext').on('click', function() {
			$('#ext-empty').hide();
			const i = extIdx++;
			$('#wrapper-extensions').append(`<tr class="ext-row">
				<td><select name="extensions[${i}][master_extension_id]" class="form-control form-control-sm" required>${extOptionsHtml}</select></td>
				<td><input type="text" name="extensions[${i}][custom_value]" class="form-control form-control-sm input-money text-right" placeholder="Kosong = total TSI"></td>
				<td class="ext-indemnity-cell"><select name="extensions[${i}][indemnity_id]" class="form-control form-control-sm ext-indemnity" style="display:none">${indemnityOptionsHtml}</select><span class="text-muted ext-indemnity-na">-</span></td>
				<td class="text-center"><button type="button" class="btn btn-sm btn-danger btn-del-ext">&times;</button></td>
			</tr>`);
		});

		$(document).on('click', '.btn-del-ext', function() {
			$(this).closest('tr').remove();
			if (!$('.ext-row').length) {
				$('#ext-empty').show();
			}
		});

		// Indemnity hanya muncul (dan wajib) pada baris perluasan akumulasi (BI)
		function syncIndemnity($row) {
			const isAcc = String($row.find('select[name$="[master_extension_id]"] option:selected').data('acc')) === '1';
			const $sel = $row.find('.ext-indemnity');
			$sel.toggle(isAcc).prop('required', isAcc);
			$sel.next('.select2-container').toggle(isAcc); // wadah Select2 ikut tampil/sembunyi
			$row.find('.ext-indemnity-na').toggle(!isAcc);
			if (!isAcc) {
				$sel.val('');
				AppInputs.sync($sel);
			}
		}
		$(document).on('change', 'select[name$="[master_extension_id]"]', function() {
			syncIndemnity($(this).closest('tr'));
		});
		$('.ext-row').each(function() {
			syncIndemnity($(this));
		});

		// ===== DATA TARIF OJK GEMPA BUMI (zona dari kab/kota, konstruksi, wilayah kendaraan) =====
		const REGIONS = <?= json_encode(array_map(function ($r) {
							return [(int) $r['id'], $r['province'], $r['regency'], (int) $r['eq_zone'], (int) $r['motor_region']];
						}, $regions ?? [])) ?>;
		const ROMAN = {
			1: 'I',
			2: 'II',
			3: 'III',
			4: 'IV',
			5: 'V'
		};
		const PROVINCES = REGIONS.map(function(r) {
			return r[1];
		}).filter(function(p, i, a) {
			return a.indexOf(p) === i;
		});

		// Data wilayah/konstruksi dibutuhkan bila: jenis asuransi bertarif gempa bumi, atau ada perluasan bertarif gempa bumi
		function eqNeeds() {
			const scheme = String($('#type_of_cover_id option:selected').data('scheme') || 'none');
			let hasEqExt = false;
			$('select[name$="[master_extension_id]"]').each(function() {
				if (String($(this).find('option:selected').data('eq')) === '1') {
					hasEqExt = true;
				}
			});
			return {
				scheme: scheme,
				region: scheme === 'earthquake' || hasEqExt,
				cls: scheme === 'earthquake' || (hasEqExt && scheme !== 'motor')
			};
		}

		function showZone($row) {
			const id = parseInt($row.find('.eq-region').val(), 10);
			const r = REGIONS.find(function(x) {
				return x[0] === id;
			});
			$row.find('.eq-zone-info').text(r ? 'Zona gempa bumi ' + ROMAN[r[3]] + '  |  Wilayah tarif kendaraan ' + r[4] : '');
		}

		function fillRegencies($row, selectedId) {
			const prov = $row.find('.eq-province').val();
			const $r = $row.find('.eq-region').empty().append('<option value="">-- Kab/Kota --</option>');
			REGIONS.filter(function(r) {
				return r[1] === prov;
			}).forEach(function(r) {
				$r.append($('<option>').val(r[0]).text(r[2]));
			});
			if (selectedId) {
				$r.val(String(selectedId));
			}
			AppInputs.sync($r); // segarkan tampilan Select2 tanpa memicu handler aplikasi
			showZone($row);
		}

		function initEqRow($row) {
			const $p = $row.find('.eq-province');
			if ($p.children().length <= 1) {
				PROVINCES.forEach(function(p) {
					$p.append($('<option>').val(p).text(p));
				});
			}
			const sel = parseInt($row.find('.eq-region').attr('data-selected'), 10);
			if (sel) {
				const r = REGIONS.find(function(x) {
					return x[0] === sel;
				});
				if (r) {
					$p.val(r[1]);
					AppInputs.sync($p);
					fillRegencies($row, sel);
				}
			}
		}

		function applyEqRules() {
			const n = eqNeeds();
			$('.item-row').each(function() {
				const $row = $(this);
				$row.find('.eq-fields').toggle(n.region);
				$row.find('.eq-class-fields').toggle(n.cls);
				$row.find('.eq-province, .eq-region').prop('required', n.region);
				$row.find('.eq-structure').prop('required', n.cls);
				// jumlah lantai: hanya konstruksi Steel/Wood/RC dan bukan dwelling (kode okupasi 2976)
				const occ = String($row.find('select[name$="[occupancy_code]"]').val() || '');
				const needFloors = n.cls && $row.find('.eq-structure').val() === 'steel_wood_rc' && occ !== '2976';
				$row.find('.eq-floors').toggle(needFloors).prop('required', needFloors);
			});
			$('#motor-cover-wrap').toggle(n.scheme === 'motor');
			$('#motor_cover_type').prop('required', n.scheme === 'motor');
			const needUsd = n.cls && String($('select[name="currency"]').val()) !== 'USD';
			$('#usd-rate-wrap').toggle(needUsd);
			$('#usd_rate').prop('required', needUsd);
		}

		$(document).on('change', '.eq-province', function() {
			fillRegencies($(this).closest('.item-row'), null);
		});
		$(document).on('change', '.eq-region', function() {
			showZone($(this).closest('.item-row'));
		});
		$(document).on('change', '.eq-structure, select[name$="[occupancy_code]"]', applyEqRules);
		$(document).on('change', 'select[name$="[master_extension_id]"]', applyEqRules);
		$('#type_of_cover_id').on('change', applyEqRules);
		$('select[name="currency"]').on('change', applyEqRules);
		$('.item-row').each(function() {
			initEqRow($(this));
		});
		applyEqRules();

		// ===== KODE OKUPASI & KELAS KONSTRUKSI: wajib hanya untuk Fire / Property / PAR =====
		function isPropertyCover() {
			// flag requires_occupancy dari master jaminan (diatur admin), bukan tebakan nama
			return String($('#type_of_cover_id option:selected').data('requires-occupancy')) === '1';
		}

		function applyPropertyRules(resetValues) {
			const prop = isPropertyCover();
			$('.item-row').each(function() {
				const $occ = $(this).find('select[name$="[occupancy_code]"]');
				const $cls = $(this).find('select[name$="[construction_class]"]');
				$occ.prop('required', prop);
				$cls.prop('required', prop);
				if (resetValues) {
					if (prop && !$cls.val()) {
						$cls.val('1');
						AppInputs.sync($cls);
					} // default lama: Kelas I
					if (!prop) {
						$cls.val('');
						AppInputs.sync($cls);
					} // produk non-properti: tanpa kelas
				}
			});
		}

		$('#type_of_cover_id').on('change', function() {
			applyPropertyRules(true);
		});
		applyPropertyRules(false);

		$('#btn-add-item').click(function() {
			let htmlRow = `
            <tr class="item-row">
               <td>
                  <select name="items[${rowIndex}][occupancy_code]" class="form-control form-control-sm fw-medium" required>
                     ${occupanciesOptions}
                  </select>
               </td>
               <td>
                  <select name="items[${rowIndex}][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
                     <option value="">-- Tidak Ada --</option>
                     <option value="1">Kelas I (Beton/Tahan Api)</option>
                     <option value="2">Kelas II (Semi Beton)</option>
                     <option value="3">Kelas III (Kayu/Panggung)</option>
                  </select>
               </td>
               <td>
                  <textarea name="items[${rowIndex}][interest_insured]" rows="2" class="form-control form-control-sm" placeholder="e.g. Item Aset Tambahan" required></textarea>
               </td>
               <td>
                  <textarea name="items[${rowIndex}][risk_location]" rows="2" class="form-control form-control-sm" placeholder="e.g. Alamat Detail Lokasi" required></textarea>
								<div class="eq-fields border-top mt-2 pt-2" style="display:none">
									<div class="small text-muted font-weight-bold mb-1">Data Tarif OJK Gempa Bumi</div>
									<select class="form-control form-control-sm mb-1 eq-province"><option value="">-- Provinsi --</option></select>
									<select name="items[${rowIndex}][region_id]" class="form-control form-control-sm mb-1 eq-region" ><option value="">-- Kab/Kota --</option></select>
									<div class="eq-class-fields">
										<select name="items[${rowIndex}][eq_structure]" class="form-control form-control-sm mb-1 eq-structure">
											<option value="">-- Jenis Konstruksi --</option>
											<option value="steel_wood_rc">Rangka Steel / Wood / RC (Baja, Kayu, Beton Bertulang)</option>
									<option value="others">Others (tanpa rangka Baja / Kayu / Beton Bertulang)</option>
										</select>
										<input type="number" min="1" max="200" name="items[${rowIndex}][eq_floors]" class="form-control form-control-sm eq-floors" placeholder="Jumlah lantai (termasuk basement)" value="" style="display:none">
									</div>
									<div class="small text-info eq-zone-info mt-1"></div>
								</div>
               </td>
               <td>
                  <input type="text" name="items[${rowIndex}][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" placeholder="0" required>
               </td>
               <td class="text-center">
                  <button type="button" class="btn btn-sm btn-danger btn-remove-row">${iconTrash}</button>
               </td>
            </tr>
         `;
			$('#wrapper-items').append(htmlRow);

			// baris baru: ikuti aturan produk saat ini
			$('#wrapper-items .item-row').last().find('select[name$="[construction_class]"]').val(isPropertyCover() ? '1' : '').each(function() {
				AppInputs.sync(this);
			});
			initEqRow($('#wrapper-items .item-row').last());
			applyEqRules();
			applyPropertyRules(false);
			rowIndex++;
		});

		$(document).on('click', '.btn-remove-row', function() {
			$(this).closest('tr').remove();
		});

		// Format nominal (ribuan + 2 desimal), rate dinamis & Select2 ditangani global oleh app-inputs.js

		$('input[name="insured_period"]').change(function() {
			if ($(this).val() === 'tba') {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', true).val('');
			} else {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
			}
		});

		// 📌 RULE STEP 1: Lock/Disable Extended Cover saat Load & Change
		function checkExtendedCoverLock() {
			let selectedText = $('#type_of_cover_id option:selected').data('name') || $('#type_of_cover_id option:selected').text();
			selectedText = selectedText.toUpperCase();

			if (isPropertyCover()) {
				$('select[name="extended_type_of_cover"]').val('').prop('disabled', true).trigger('change');
				AppInputs.sync($('select[name="extended_type_of_cover"]'));
			} else {
				$('select[name="extended_type_of_cover"]').prop('disabled', false);
			}
		}

		// Jalankan saat halaman dibuka
		checkExtendedCoverLock();

		$('#type_of_cover_id').change(function() {
			checkExtendedCoverLock();
		});
	});
</script>