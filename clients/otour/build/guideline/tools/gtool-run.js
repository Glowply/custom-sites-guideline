(function () {
  var out = {};
  try {
    if (MODE === 'colors') {
      var engine = GlowplyColors.create(CCORE), tpl = INPUT, extras = tpl.extras || {};
      out.format = engine.validate(tpl, { fixture: false });
      out.palettes = []; var failed = out.format.length > 0;
      (tpl.palettes || []).forEach(function (p) {
        var d = engine.derive(p.inputs, extras, p.pins), res = engine.check(d.schemes, extras, { tone: tpl.tone });
        var fails = res.filter(function (r) { return r.status === 'fail'; }), warns = res.filter(function (r) { return r.status === 'warn'; });
        if (fails.length) failed = true;
        out.palettes.push({ id: p.id, pass: res.length - fails.length - warns.length, fail: fails, warn: warns,
          notes: d.notes.filter(function (n) { return n.scheme === 'default'; }),
          backgrounds: engine.backgroundSwatches(tpl, p.inputs.brand).map(function (s) { return s.value + ' ' + s.label.en; }),
          tokens: engine.variables(d.schemes, extras) });
      });
      out.failed = failed;
      if (!failed) {
        var first = tpl.palettes[0], d0 = engine.derive(first.inputs, extras, first.pins), gs = {};
        Object.keys(CCORE.breakdance.globalSettings).forEach(function (path) { gs[path] = '{var-' + CCORE.tokens[CCORE.breakdance.globalSettings[path]].cssName + '}'; });
        Object.assign(gs, CCORE.breakdance.globalSettingsLiterals || {});
        out.seed = { format: CCORE.setupTool.seedFormat, coreVersion: CCORE.version, file: tpl, palette: first.id,
          variables: engine.variables(d0.schemes, extras), schemeCss: engine.css(d0.schemes, extras, { variables: false }),
          selectors: Object.keys(CCORE.schemes).map(function (k) { return CCORE.schemes[k].class; }), globalSettings: gs };
      }
    } else if (MODE === 'type') {
      var te = GlowplyType.create(TCORE), tt = INPUT;
      out.format = te.validate(tt);
      if (!out.format.length) {
        var c = te.check(tt);
        out.results = c.results; out.failed = c.results.some(function (r) { return r.level === 'fail'; });
        var v = c.switches[0].values;
        out.sizes = {}; ['desktop', 'tablet', 'phone'].forEach(function (bp) { try { out.sizes[bp] = te.sizes(tt, v, bp); } catch (e) { out.sizes[bp] = String(e); } });
        if (!out.failed) {
          var shaped = te.variables(v, { all: true }), vars = {};
          Object.keys(shaped).forEach(function (id) { vars[id] = { type: TCORE.tokens[id].type, value: shaped[id] }; });
          var g = {}, L = TCORE.breakdance.globalSettings.links;
          Object.keys(L).forEach(function (k) { g[k] = L[k]; });
          g[TCORE.breakdance.globalSettings.baseSize] = { breakpoint_base: { number: tt.scale.base, unit: 'px', style: tt.scale.base + 'px' } };
          var r = TCORE.breakdance.globalSettings.ratio, rr = {};
          rr[r.breakpoints.desktop] = tt.scale.ratio.desktop; rr[r.breakpoints.tablet] = tt.scale.ratio.tablet; rr[r.breakpoints.phone] = tt.scale.ratio.phone;
          g[r.path] = rr;
          out.seed = { format: TCORE.setupTool.seedFormat, coreVersion: TCORE.version, file: tt, variables: vars, globalSettings: g };
        }
      } else out.failed = true;
    } else if (MODE === 'lint-html' || MODE === 'lint-css') {
      var le = GlowplyType.create(TCORE);
      out.found = le.lint(INPUT, { css: MODE === 'lint-css' });
      out.fail = out.found.filter(function (f) { return f.level === 'fail'; }).length;
      out.warn = out.found.filter(function (f) { return f.level === 'warn'; }).length;
    }
  } catch (e) { out.error = String(e && e.stack || e); }
  var pre = document.createElement('pre'); pre.id = 'out'; pre.textContent = JSON.stringify(out); document.body.appendChild(pre);
})();
