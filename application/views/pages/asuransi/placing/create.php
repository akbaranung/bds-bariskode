<!-- asuransi/placing/create.php -->
<div class="page-header d-print-none">
	<div class="container-fluid">
		<div class="row g-2 align-items-center">
			<div class="col">
				<h2 class="page-title">Modul Drafting</h2>
				<p class="page-title">Penerbitan Placing Slip Baru</p>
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

		<form action="<?= base_url('asuransi/placing/store') ?>" method="POST" id="form-placing">
			<input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

			<div class="row row-cards">
				<div class="col-md-6">
					<div class="card" style="min-height: 380px;">
						<div class="card-header">
							<h5 class="card-title">Informasi Tertanggung & Penanggung</h5>
						</div>
						<div class="card-body">

							<div class="mb-3">
								<label class="form-label required">Pilih Klien / Nasabah / Mitra</label>
								<select name="client_id" class="form-control font-weight-bold select2" required>
									<option value="">-- Pilih Akun Nasabah Terdaftar --</option>
									<?php foreach ($clients as $c): ?>
										<option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['code']) ?>)</option>
									<?php endforeach; ?>
									<!-- <option value="99999">Non-group</option> -->
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label required">Account Officer / Marketing (AO)</label>
								<select name="marketing_id" class="form-control select2" required>
									<option value="">-- Pilih Marketing / AO --</option>
									<?php if (!empty($marketings)): ?>
										<?php foreach ($marketings as $m): ?>
											<option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama'] ?? $m['name']) ?> <?= !empty($m['code']) ? '(' . htmlspecialchars($m['code']) . ')' : '' ?></option>
										<?php endforeach; ?>
									<?php endif; ?>
								</select>
							</div>

							<div class="mb-3">
								<label class="form-label">Atas Nama Jaminan Tambahan (QQ Name)</label>
								<input type="text" name="insured_name_qq" class="form-control" placeholder="e.g. PT Bank Mandiri (Persero) Tbk">
							</div>

							<div class="mb-3">
								<label class="form-label">Alamat Jaminan Tambahan (QQ Address)</label>
								<textarea name="insured_address_qq" id="insured_address_qq" class="form-control" rows="2" placeholder="Alamat lengkap lokasi/kantor QQ"></textarea>
							</div>

							<div class="mb-3">
								<label class="form-label required">Perusahaan Perasuransian Partner (Target Insurer)</label>
								<select name="insurer_id" class="form-control font-weight-bold text-uppercase select2" required>
									<option value="">-- Pilih Asuransi Penanggung Resmi OJK --</option>
									<?php foreach ($insurers as $ins): ?>
										<option value="<?= $ins['id'] ?>" <?= $ins['code'] === 'FCI' ? 'selected' : '' ?>><?= htmlspecialchars($ins['name']) ?> (<?= htmlspecialchars($ins['code']) ?>)</option>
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
										<option value="<?= $cov['id'] ?>"
											data-name="<?= htmlspecialchars($cov['name']) ?>" data-requires-occupancy="<?= (int) ($cov['requires_occupancy'] ?? 0) ?>" data-scheme="<?= htmlspecialchars($cov['tariff_scheme'] ?? 'none') ?>"
											data-clause="<?= htmlspecialchars($cov['clause'] ?? '') ?>">
											<?= htmlspecialchars($cov['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<!-- 📌 [BARU] Extended Type of Cover -->
							<div class="mb-3">
								<label class="form-label">Perluasan Jaminan Utama (Extended Type of Cover)</label>
								<select name="extended_type_of_cover" class="form-control select2">
									<option value="">-- Tidak Ada Perluasan --</option>
									<option value="Business Interruption (BI / Loss of Profits)">Business Interruption (BI / Loss of Profits)</option>
									<option value="RSMDCC">RSMDCC</option>
									<option value="Others">Others (Perluasan Lainnya)</option>
								</select>
							</div>

							<div class="mb-3" id="usd-rate-wrap" style="display:none">
								<label class="form-label required">Kurs Acuan USD (IDR per 1 USD)</label>
								<input type="number" step="0.01" min="1" name="usd_rate" id="usd_rate" class="form-control text-end" placeholder="mis. 16250" value="">
								<small class="text-muted">Dipakai menentukan pita nilai pertanggungan OJK (deductible &amp; minimum hari BI). Bukan kurs transaksi.</small>
							</div>

							<div class="mb-3" id="motor-cover-wrap" style="display:none">
								<label class="form-label required">Jenis Pertanggungan Kendaraan</label>
								<select name="motor_cover_type" id="motor_cover_type" class="form-control">
									<option value="">-- Pilih --</option>
									<option value="comprehensive">Comprehensive</option>
									<option value="tlo">Total Loss Only (TLO)</option>
								</select>
								<small class="text-muted">Menentukan rentang tarif gempa bumi OJK kendaraan bermotor.</small>
							</div>

							<div class="mb-3">
								<label class="form-label required">Mata Uang Transaksi (Currency)</label>
								<select name="currency" class="form-control font-weight-bold select2" required>
									<option value="IDR" selected>Rupiah (IDR)</option>
									<option value="USD">US Dollar (USD)</option>
								</select>
							</div>

							<div class="row">
								<div class="col-12 mb-2">
									<label class="form-label required">Pilihan Skema Periode</label>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_tba" value="tba" checked="checked">
										<label class="form-check-label" for="period_tba">TBA (To Be Advised)</label>
									</div>
									<div class="form-check form-check-inline">
										<input class="form-check-input" type="radio" name="insured_period" id="period_fixed" value="periode">
										<label class="form-check-label" for="period_fixed">Periode Tetap</label>
									</div>
								</div>
							</div>

							<div class="row">
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Mulai (Period Start)</label>
										<input type="date" name="period_start" class="form-control" required>
									</div>
								</div>
								<div class="col-md-6">
									<div class="mb-3">
										<label class="form-label required">Periode Berakhir (Period End)</label>
										<input type="date" name="period_end" class="form-control" required>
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
							<textarea class="ckeditor" id="clauses_extensions" name="clauses_extensions" placeholder="Masukkan draf klausul atau syarat khusus (misal: Flexas Clause, RSMDCC, Earthquake Clause, dll.)"></textarea>
							<small class="text-muted">Dapat berupa poin-poin klausul bebas yang nantinya bisa disempurnakan lagi saat hendak mencetak PDF resmi.</small>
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
								</tbody>
							</table>
						</div>
						<div class="card-body py-2">
							<small class="text-muted" id="ext-empty">Rate diisi underwriter saat approve rate. Nilai custom kosong = dihitung dari total TSI.</small>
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
										<tr class="item-row">
											<td class="align-top">
												<select name="items[0][occupancy_code]" class="form-control form-control-sm fw-medium select2" required>
													<option value="">-- Pilih Kode Okupasi --</option>
													<?php foreach ($occupancies as $occ): ?>
														<option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?> (Min: <?= number_format($occ['rate_bawah_kelas_1'], 4, ',', '.') ?>%)</option>
													<?php endforeach; ?>
												</select>
											</td>
											<td class="align-top">
												<select name="items[0][construction_class]" class="form-control form-control-sm font-weight-bold text-blue" required>
													<option value="">-- Tidak Ada --</option>
													<option value="1">Kelas I (Beton/Tahan Api)</option>
													<option value="2">Kelas II (Semi Beton)</option>
													<option value="3">Kelas III (Kayu/Panggung)</option>
												</select>
											</td>
											<td class="align-top">
												<textarea name="items[0][interest_insured]" rows="2" class="form-control form-control-sm" placeholder="e.g. Bangunan Ruko & Stok Barang Dagangan" required></textarea>
											</td>
											<td class="align-top">
												<textarea name="items[0][risk_location]" rows="2" class="form-control form-control-sm" placeholder="e.g. Jl. Braga No. 133, Kota Bandung" required></textarea>
												<div class="eq-fields border-top mt-2 pt-2" style="display:none">
													<div class="small text-muted font-weight-bold mb-1">Data Tarif OJK Gempa Bumi</div>
													<select class="form-control form-control-sm mb-1 eq-province">
														<option value="">-- Provinsi --</option>
													</select>
													<select name="items[0][region_id]" class="form-control form-control-sm mb-1 eq-region">
														<option value="">-- Kab/Kota --</option>
													</select>
													<div class="eq-class-fields">
														<select name="items[0][eq_structure]" class="form-control form-control-sm mb-1 eq-structure">
															<option value="">-- Jenis Konstruksi --</option>
															<option value="steel_wood_rc">Rangka Steel / Wood / RC (Baja, Kayu, Beton Bertulang)</option>
															<option value="others">Others (tanpa rangka Baja / Kayu / Beton Bertulang)</option>
														</select>
														<input type="number" min="1" max="200" name="items[0][eq_floors]" class="form-control form-control-sm eq-floors" placeholder="Jumlah lantai (termasuk basement)" value="" style="display:none">
													</div>
													<div class="small text-info eq-zone-info mt-1"></div>
												</div>
											</td>
											<td class="align-top">
												<input type="text" name="items[0][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" placeholder="0" required>
											</td>
											<td class="text-center text-muted align-top">—</td>
										</tr>
									</tbody>
								</table>
							</div>
						</div>

						<div class="card-footer text-right">
							<a href="<?= base_url('asuransi/placing') ?>" class="btn btn-secondary">Batal</a>
							<button type="submit" class="btn btn-primary">Kunci & Ajukan Berkas</button>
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
		let rowIndex = 1;
		const iconTrash = <?= json_encode(tabler_icon('trash')) ?>;

		const occupanciesOptions = `
         <option value="">-- Pilih Kode Okupasi --</option>
         <?php foreach ($occupancies as $occ): ?>
            <option value="<?= $occ['code'] ?>"><?= htmlspecialchars($occ['code']) ?> - <?= htmlspecialchars($occ['description']) ?> (Min: <?= number_format($occ['rate_bawah_kelas_1'], 4, ',', '.') ?>%)</option>
         <?php endforeach; ?>
      `;

		// ===== PERLUASAN JAMINAN (rate diisi underwriter saat approve rate) =====
		const extOptionsHtml = <?= json_encode('<option value="">-- Pilih Perluasan --</option>' . implode('', array_map(function ($t) {
									return '<option value="' . (int) $t['id'] . '" data-acc="' . (int) $t['is_accumulated'] . '" data-eq="' . (int) (($t['tariff_type'] ?? '') === 'earthquake') . '">' . htmlspecialchars($t['name']) . '</option>';
								}, $extension_types ?? []))) ?>;
		const indemnityOptionsHtml = <?= json_encode('<option value="">-- Pilih Indemnity --</option>' . implode('', array_map(function ($d) {
											return '<option value="' . (int) $d['id'] . '">' . htmlspecialchars($d['name']) . ' (' . (float) $d['factor_1'] . '% x ' . (float) $d['factor_2'] . '%)</option>';
										}, $indemnity_types ?? []))) ?>;
		let extIdx = 0;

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
			$row.find('.ext-indemnity-na').toggle(!isAcc);
			if (!isAcc) {
				$sel.val('');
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
					} // default lama: Kelas I
					if (!prop) {
						$cls.val('');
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
						<input type="text" name="items[${rowIndex}][sum_insured]" class="form-control form-control-sm input-money text-right font-weight-bold" placeholder="0,00" required>
               </td>
               <td class="text-center">
                  <button type="button" class="btn btn-sm btn-danger btn-remove-row">${iconTrash}</button>
               </td>
            </tr>
         `;
			$('#wrapper-items').append(htmlRow);

			// baris baru: ikuti aturan produk saat ini
			$('#wrapper-items .item-row').last().find('select[name$="[construction_class]"]').val(isPropertyCover() ? '1' : '');
			initEqRow($('#wrapper-items .item-row').last());
			applyEqRules();
			applyPropertyRules(false);
			rowIndex++;
		});

		$(document).on('click', '.btn-remove-row', function() {
			$(this).closest('tr').remove();
		});

		// Auto masking dinamis sesuai pilihan Currency
		$(document).on('keyup change', '.input-money', function() {
			let curr = $('select[name="currency"]').val();
			let rawVal = $(this).val();

			if (curr === 'USD') {
				// USD: Format ribuan pakai koma, desimal pakai titik
				let cleanVal = rawVal.replace(/[^0-9.]/g, '');
				let parts = cleanVal.split('.');

				// Format bagian ribuan
				if (parts[0] !== undefined) {
					parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
				}

				// Jika user mengetik titik desimal
				if (parts.length > 1) {
					let decimal = parts[1].substring(0, 2); // Maks 2 digit desimal
					$(this).val(parts[0] + '.' + decimal);
				} else {
					$(this).val(parts[0]);
				}
			} else {
				// IDR: Format ribuan pakai titik, desimal pakai koma
				let cleanVal = rawVal.replace(/[^0-9,]/g, '');
				let parts = cleanVal.split(',');

				// Format bagian ribuan
				if (parts[0] !== undefined) {
					parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
				}

				// Jika user mengetik koma desimal
				if (parts.length > 1) {
					let decimal = parts[1].substring(0, 2); // Maks 2 digit desimal
					$(this).val(parts[0] + ',' + decimal);
				} else {
					$(this).val(parts[0]);
				}
			}
		});

		if ($('input[name="insured_period"]:checked').val() === 'tba') {
			$('input[name="period_start"], input[name="period_end"]').prop('disabled', true);
		} else {
			$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
		}

		$('input[name="insured_period"]').change(function() {
			if ($(this).val() === 'tba') {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', true).val('');
			} else {
				$('input[name="period_start"], input[name="period_end"]').prop('disabled', false);
				$('input[name="period_start"]').val('<?= date('Y-m-d') ?>');
				$('input[name="period_end"]').val('<?= date('Y-m-d', strtotime('+1 year')) ?>');
			}
		});

		$('select[name="currency"]').change(function() {
			if ($(this).val() === 'IDR') {
				$('.type_currency').html('IDR')
			} else {
				$('.type_currency').html('USD')
			}
		});

		// 📌 RULE STEP 1: Lock/Disable Extended Cover untuk Produk Fire / Property / PAR
		function checkExtendedCoverLock() {
			let selectedText = $('#type_of_cover_id option:selected').data('name') || $('#type_of_cover_id option:selected').text();
			selectedText = selectedText.toUpperCase();

			if (isPropertyCover()) {
				$('select[name="extended_type_of_cover"]').val('').prop('disabled', true).trigger('change');
			} else {
				$('select[name="extended_type_of_cover"]').prop('disabled', false);
			}
		}

		$('#type_of_cover_id').change(function() {
			checkExtendedCoverLock();

			// 📌 AUTO-POPULATE CLAUSE DARI MASTER DATA
			let selectedClause = $('#type_of_cover_id option:selected').data('clause') || '';

			// 1. Jika menggunakan CKEditor 4 / Standard CKEditor Instance:
			if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['clauses_extensions']) {
				CKEDITOR.instances['clauses_extensions'].setData(selectedClause);
			}
			// 2. Jika menggunakan CKEditor 5:
			else if (window.editorClausesExtensions) {
				window.editorClausesExtensions.setData(selectedClause);
			}
			// 3. Fallback jika CKEditor belum/tidak di-load (Standard Textarea):
			else {
				$('#clauses_extensions').val(selectedClause);
			}
		});
	});
</script>