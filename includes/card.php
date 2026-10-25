<article class="scholarship-card" data-scholarship-id="<?= (int)$s['id'] ?>">
 <div class="card-top"><span class="provider-mark"><?php $logo=$s['logo'] ?: $s['provider_logo']; if ($logo): ?><img src="<?= e(url($logo)) ?>" alt="<?= e($s['provider_name']) ?> logo" loading="lazy"><?php else: ?><?= e(mb_substr($s['provider_name'],0,1)) ?><?php endif; ?></span><span class="status status-<?= badge_class($s['status']) ?>"><?= e($s['status']) ?></span></div>
 <p class="eyebrow provider-name"><?= e($s['provider_name']) ?></p><h3><a href="<?= e(page_url('scholarship',['id'=>$s['id']])) ?>"><?= e($s['name']) ?></a></h3>
 <p class="card-summary"><?= e($s['short_description']) ?></p>
 <div class="tag-row"><span class="tag"><?= e($s['type_name']) ?></span><span class="tag"><?= e(names($s['education_levels'])) ?></span></div>
 <p class="card-meta"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= e(names($s['domiciles'])) ?></p><p class="card-benefit"><?= e($s['benefits']) ?></p>
 <dl class="card-dates"><div><dt>Opens</dt><dd><?= e(date_label($s['opening_date'])) ?></dd></div><div><dt>Closes</dt><dd><?= e(date_label($s['closing_date'])) ?></dd></div></dl>
 <p class="verification"><i class="bi bi-<?= $s['is_verified'] ? 'patch-check' : 'info-circle' ?>" aria-hidden="true"></i> <?= $s['is_verified'] ? 'Verified · ' . e(date_label($s['last_verified_date'])) : 'Verification Required' ?></p>
 <div class="card-actions"><a class="btn btn-sm btn-outline-primary" href="<?= e(page_url('scholarship',['id'=>$s['id']])) ?>">View details <span aria-hidden="true">↗</span></a><button class="save-button" type="button" data-save="<?= (int)$s['id'] ?>" aria-pressed="false" aria-label="Save <?= e($s['name']) ?>"><i class="bi bi-bookmark" aria-hidden="true"></i><span>Save</span></button></div>
 <label class="compare-check"><input type="checkbox" data-compare="<?= (int)$s['id'] ?>"> Add to comparison</label>
</article>
