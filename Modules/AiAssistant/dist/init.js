const { Fragment: e, Teleport: t, computed: n, createBlock: r, createCommentVNode: i, createElementBlock: a, createElementVNode: o, createTextVNode: s, createVNode: c, defineComponent: l, h: u, mergeModels: d, nextTick: f, normalizeClass: p, onMounted: m, openBlock: h, reactive: g, ref: _, renderList: v, resolveComponent: y, toDisplayString: b, unref: x, useModel: S, vModelCheckbox: C, vModelDynamic: ee, vModelSelect: te, vModelText: w, watch: ne, withCtx: T, withDirectives: re, withKeys: ie, withModifiers: ae } = window.__invoiceshelf_vue;
//#region resources/js/api.ts
var E = {
	adminCapabilities: "/api/v1/ai/admin-capabilities",
	capabilities: "/api/v1/ai/capabilities",
	drivers: "/api/v1/ai/drivers",
	globalConfig: "/api/v1/ai/config",
	globalTest: "/api/v1/ai/test",
	companyConfig: "/api/v1/company/ai/config",
	companyTest: "/api/v1/company/ai/test",
	chat: "/api/v1/ai/chat",
	chatStream: "/api/v1/ai/chat/stream",
	conversations: "/api/v1/ai/conversations",
	conversation: (e) => `/api/v1/ai/conversations/${e}`,
	generate: "/api/v1/ai/generate"
};
//#endregion
//#region node_modules/.pnpm/dompurify@3.4.13/node_modules/dompurify/dist/purify.es.mjs
function oe(e, t) {
	(t == null || t > e.length) && (t = e.length);
	for (var n = 0, r = Array(t); n < t; n++) r[n] = e[n];
	return r;
}
function se(e) {
	if (Array.isArray(e)) return e;
}
function ce(e, t) {
	var n = e == null ? null : typeof Symbol < "u" && e[Symbol.iterator] || e["@@iterator"];
	if (n != null) {
		var r, i, a, o, s = [], c = !0, l = !1;
		try {
			if (a = (n = n.call(e)).next, t !== 0) for (; !(c = (r = a.call(n)).done) && (s.push(r.value), s.length !== t); c = !0);
		} catch (e) {
			l = !0, i = e;
		} finally {
			try {
				if (!c && n.return != null && (o = n.return(), Object(o) !== o)) return;
			} finally {
				if (l) throw i;
			}
		}
		return s;
	}
}
function D() {
	throw TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method.");
}
function O(e, t) {
	return se(e) || ce(e, t) || le(e, t) || D();
}
function le(e, t) {
	if (e) {
		if (typeof e == "string") return oe(e, t);
		var n = {}.toString.call(e).slice(8, -1);
		return n === "Object" && e.constructor && (n = e.constructor.name), n === "Map" || n === "Set" ? Array.from(e) : n === "Arguments" || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(n) ? oe(e, t) : void 0;
	}
}
var ue = Object.entries, de = Object.setPrototypeOf, fe = Object.isFrozen, pe = Object.getPrototypeOf, me = Object.getOwnPropertyDescriptor, k = Object.freeze, A = Object.seal, he = Object.create, ge = typeof Reflect < "u" && Reflect, _e = ge.apply, ve = ge.construct;
k ||= function(e) {
	return e;
}, A ||= function(e) {
	return e;
}, _e ||= function(e, t) {
	var n = [...arguments].slice(2);
	return e.apply(t, n);
}, ve ||= function(e) {
	return new e(...[...arguments].slice(1));
};
var ye = F(Array.prototype.forEach), be = F(Array.prototype.lastIndexOf), xe = F(Array.prototype.pop), Se = F(Array.prototype.push), Ce = F(Array.prototype.splice), we = Array.isArray, Te = F(String.prototype.toLowerCase), Ee = F(String.prototype.toString), De = F(String.prototype.match), Oe = F(String.prototype.replace), ke = F(String.prototype.indexOf), Ae = F(String.prototype.trim), je = F(Number.prototype.toString), j = F(Boolean.prototype.toString), Me = typeof BigInt > "u" ? null : F(BigInt.prototype.toString), M = typeof Symbol > "u" ? null : F(Symbol.prototype.toString), N = F(Object.prototype.hasOwnProperty), Ne = F(Object.prototype.toString), P = F(RegExp.prototype.test), Pe = Fe(TypeError);
function F(e) {
	return function(t) {
		t instanceof RegExp && (t.lastIndex = 0);
		var n = [...arguments].slice(1);
		return _e(e, t, n);
	};
}
function Fe(e) {
	return function() {
		return ve(e, [...arguments]);
	};
}
function I(e, t) {
	let n = arguments.length > 2 && arguments[2] !== void 0 ? arguments[2] : Te;
	if (de && de(e, null), !we(t)) return e;
	let r = t.length;
	for (; r--;) {
		let i = t[r];
		if (typeof i == "string") {
			let e = n(i);
			e !== i && (fe(t) || (t[r] = e), i = e);
		}
		e[i] = !0;
	}
	return e;
}
function Ie(e) {
	for (let t = 0; t < e.length; t++) N(e, t) || (e[t] = null);
	return e;
}
function L(e) {
	let t = he(null);
	for (let r of ue(e)) {
		var n = O(r, 2);
		let i = n[0], a = n[1];
		N(e, i) && (t[i] = we(a) ? Ie(a) : a && typeof a == "object" && a.constructor === Object ? L(a) : a);
	}
	return t;
}
function Le(e) {
	switch (typeof e) {
		case "string": return e;
		case "number": return je(e);
		case "boolean": return j(e);
		case "bigint": return Me ? Me(e) : "0";
		case "symbol": return M ? M(e) : "Symbol()";
		case "undefined": return Ne(e);
		case "function":
		case "object": {
			if (e === null) return Ne(e);
			let t = e, n = R(t, "toString");
			if (typeof n == "function") {
				let e = n(t);
				return typeof e == "string" ? e : Ne(e);
			}
			return Ne(e);
		}
		default: return Ne(e);
	}
}
function R(e, t) {
	for (; e !== null;) {
		let n = me(e, t);
		if (n) {
			if (n.get) return F(n.get);
			if (typeof n.value == "function") return F(n.value);
		}
		e = pe(e);
	}
	function n() {
		return null;
	}
	return n;
}
function Re(e) {
	try {
		return P(e, ""), !0;
	} catch {
		return !1;
	}
}
var ze = k(/* @__PURE__ */ "a.abbr.acronym.address.area.article.aside.audio.b.bdi.bdo.big.blink.blockquote.body.br.button.canvas.caption.center.cite.code.col.colgroup.content.data.datalist.dd.decorator.del.details.dfn.dialog.dir.div.dl.dt.element.em.fieldset.figcaption.figure.font.footer.form.h1.h2.h3.h4.h5.h6.head.header.hgroup.hr.html.i.img.input.ins.kbd.label.legend.li.main.map.mark.marquee.menu.menuitem.meter.nav.nobr.ol.optgroup.option.output.p.picture.pre.progress.q.rp.rt.ruby.s.samp.search.section.select.shadow.slot.small.source.spacer.span.strike.strong.style.sub.summary.sup.table.tbody.td.template.textarea.tfoot.th.thead.time.tr.track.tt.u.ul.var.video.wbr".split(".")), Be = k(/* @__PURE__ */ "svg.a.altglyph.altglyphdef.altglyphitem.animatecolor.animatemotion.animatetransform.circle.clippath.defs.desc.ellipse.enterkeyhint.exportparts.filter.font.g.glyph.glyphref.hkern.image.inputmode.line.lineargradient.marker.mask.metadata.mpath.part.path.pattern.polygon.polyline.radialgradient.rect.stop.style.switch.symbol.text.textpath.title.tref.tspan.view.vkern".split(".")), Ve = k([
	"feBlend",
	"feColorMatrix",
	"feComponentTransfer",
	"feComposite",
	"feConvolveMatrix",
	"feDiffuseLighting",
	"feDisplacementMap",
	"feDistantLight",
	"feDropShadow",
	"feFlood",
	"feFuncA",
	"feFuncB",
	"feFuncG",
	"feFuncR",
	"feGaussianBlur",
	"feImage",
	"feMerge",
	"feMergeNode",
	"feMorphology",
	"feOffset",
	"fePointLight",
	"feSpecularLighting",
	"feSpotLight",
	"feTile",
	"feTurbulence"
]), He = k([
	"animate",
	"color-profile",
	"cursor",
	"discard",
	"font-face",
	"font-face-format",
	"font-face-name",
	"font-face-src",
	"font-face-uri",
	"foreignobject",
	"hatch",
	"hatchpath",
	"mesh",
	"meshgradient",
	"meshpatch",
	"meshrow",
	"missing-glyph",
	"script",
	"set",
	"solidcolor",
	"unknown",
	"use"
]), Ue = k(/* @__PURE__ */ "math.menclose.merror.mfenced.mfrac.mglyph.mi.mlabeledtr.mmultiscripts.mn.mo.mover.mpadded.mphantom.mroot.mrow.ms.mspace.msqrt.mstyle.msub.msup.msubsup.mtable.mtd.mtext.mtr.munder.munderover.mprescripts".split(".")), We = k([
	"maction",
	"maligngroup",
	"malignmark",
	"mlongdiv",
	"mscarries",
	"mscarry",
	"msgroup",
	"mstack",
	"msline",
	"msrow",
	"semantics",
	"annotation",
	"annotation-xml",
	"mprescripts",
	"none"
]), Ge = k(["#text"]), Ke = k(/* @__PURE__ */ "accept.action.align.alt.autocapitalize.autocomplete.autopictureinpicture.autoplay.background.bgcolor.border.capture.cellpadding.cellspacing.checked.cite.class.clear.color.cols.colspan.command.commandfor.controls.controlslist.coords.crossorigin.datetime.decoding.default.dir.disabled.disablepictureinpicture.disableremoteplayback.download.draggable.enctype.enterkeyhint.exportparts.face.for.headers.height.hidden.high.href.hreflang.id.inert.inputmode.integrity.ismap.kind.label.lang.list.loading.loop.low.max.maxlength.media.method.min.minlength.multiple.muted.name.nonce.noshade.novalidate.nowrap.open.optimum.part.pattern.placeholder.playsinline.popover.popovertarget.popovertargetaction.poster.preload.pubdate.radiogroup.readonly.rel.required.rev.reversed.role.rows.rowspan.spellcheck.scope.selected.shape.size.sizes.slot.span.srclang.start.src.srcset.step.style.summary.tabindex.title.translate.type.usemap.valign.value.width.wrap.xmlns".split(".")), qe = k(/* @__PURE__ */ "accent-height.accumulate.additive.alignment-baseline.amplitude.ascent.attributename.attributetype.azimuth.basefrequency.baseline-shift.begin.bias.by.class.clip.clippathunits.clip-path.clip-rule.color.color-interpolation.color-interpolation-filters.color-profile.color-rendering.cx.cy.d.dx.dy.diffuseconstant.direction.display.divisor.dominant-baseline.dur.edgemode.elevation.end.exponent.fill.fill-opacity.fill-rule.filter.filterunits.flood-color.flood-opacity.font-family.font-size.font-size-adjust.font-stretch.font-style.font-variant.font-weight.fx.fy.g1.g2.glyph-name.glyphref.gradientunits.gradienttransform.height.href.id.image-rendering.in.in2.intercept.k.k1.k2.k3.k4.kerning.keypoints.keysplines.keytimes.lang.lengthadjust.letter-spacing.kernelmatrix.kernelunitlength.lighting-color.local.marker-end.marker-mid.marker-start.markerheight.markerunits.markerwidth.maskcontentunits.maskunits.max.mask.mask-type.media.method.mode.min.name.numoctaves.offset.operator.opacity.order.orient.orientation.origin.overflow.paint-order.path.pathlength.patterncontentunits.patterntransform.patternunits.points.preservealpha.preserveaspectratio.primitiveunits.r.rx.ry.radius.refx.refy.repeatcount.repeatdur.restart.result.rotate.scale.seed.shape-rendering.slope.specularconstant.specularexponent.spreadmethod.startoffset.stddeviation.stitchtiles.stop-color.stop-opacity.stroke-dasharray.stroke-dashoffset.stroke-linecap.stroke-linejoin.stroke-miterlimit.stroke-opacity.stroke.stroke-width.style.surfacescale.systemlanguage.tabindex.tablevalues.targetx.targety.transform.transform-origin.text-anchor.text-decoration.text-orientation.text-rendering.textlength.type.u1.u2.unicode.values.viewbox.visibility.version.vert-adv-y.vert-origin-x.vert-origin-y.width.word-spacing.wrap.writing-mode.xchannelselector.ychannelselector.x.x1.x2.xmlns.y.y1.y2.z.zoomandpan".split(".")), Je = k(/* @__PURE__ */ "accent.accentunder.align.bevelled.close.columnalign.columnlines.columnspacing.columnspan.denomalign.depth.dir.display.displaystyle.encoding.fence.frame.height.href.id.largeop.length.linethickness.lquote.lspace.mathbackground.mathcolor.mathsize.mathvariant.maxsize.minsize.movablelimits.notation.numalign.open.rowalign.rowlines.rowspacing.rowspan.rspace.rquote.scriptlevel.scriptminsize.scriptsizemultiplier.selection.separator.separators.stretchy.subscriptshift.supscriptshift.symmetric.voffset.width.xmlns".split(".")), Ye = k([
	"xlink:href",
	"xml:id",
	"xlink:title",
	"xml:space",
	"xmlns:xlink"
]), Xe = A(/{{[\w\W]*|^[\w\W]*}}/g), Ze = A(/<%[\w\W]*|^[\w\W]*%>/g), Qe = A(/\${[\w\W]*/g), $e = A(/^data-[\-\w.\u00B7-\uFFFF]+$/), et = A(/^aria-[\-\w]+$/), tt = A(/^(?:(?:(?:f|ht)tps?|mailto|tel|callto|sms|cid|xmpp|matrix):|[^a-z]|[a-z+.\-]+(?:[^a-z+.\-:]|$))/i), nt = A(/^(?:\w+script|data):/i), rt = A(/[\u0000-\u0020\u00A0\u1680\u180E\u2000-\u2029\u205F\u3000]/g), it = A(/^html$/i), at = A(/^[a-z][.\w]*(-[.\w]+)+$/i), ot = A(/<[/\w!]/g), st = A(/<[/\w]/g), ct = A(/<\/no(script|embed|frames)/i), lt = A(/\/>/i), z = {
	element: 1,
	attribute: 2,
	text: 3,
	cdataSection: 4,
	entityReference: 5,
	entityNode: 6,
	processingInstruction: 7,
	comment: 8,
	document: 9,
	documentType: 10,
	documentFragment: 11,
	notation: 12
}, ut = function() {
	return typeof window > "u" ? null : window;
}, dt = function(e, t) {
	if (typeof e != "object" || typeof e.createPolicy != "function") return null;
	let n = null, r = "data-tt-policy-suffix";
	t && t.hasAttribute(r) && (n = t.getAttribute(r));
	let i = "dompurify" + (n ? "#" + n : "");
	try {
		return e.createPolicy(i, {
			createHTML(e) {
				return e;
			},
			createScriptURL(e) {
				return e;
			}
		});
	} catch {
		return console.warn("TrustedTypes policy " + i + " could not be created."), null;
	}
}, ft = function() {
	return {
		afterSanitizeAttributes: [],
		afterSanitizeElements: [],
		afterSanitizeShadowDOM: [],
		beforeSanitizeAttributes: [],
		beforeSanitizeElements: [],
		beforeSanitizeShadowDOM: [],
		uponSanitizeAttribute: [],
		uponSanitizeElement: [],
		uponSanitizeShadowNode: []
	};
}, pt = function(e, t, n, r) {
	return N(e, t) && we(e[t]) ? I(r.base ? L(r.base) : {}, e[t], r.transform) : n;
};
function mt() {
	let e = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : ut(), t = (e) => mt(e);
	if (t.version = "3.4.13", t.removed = [], !e || !e.document || e.document.nodeType !== z.document || !e.Element) return t.isSupported = !1, t;
	let n = e.document, r = n, i = r.currentScript;
	e.DocumentFragment;
	let a = e.HTMLTemplateElement, o = e.Node, s = e.Element, c = e.NodeFilter;
	e.NamedNodeMap === void 0 && (e.NamedNodeMap || e.MozNamedAttrMap), e.HTMLFormElement;
	let l = e.DOMParser, u = e.trustedTypes, d = s.prototype, f = R(d, "cloneNode"), p = R(d, "remove"), m = R(d, "nextSibling"), h = R(d, "childNodes"), g = R(d, "parentNode"), _ = R(d, "shadowRoot"), v = R(d, "attributes"), y = o && o.prototype ? R(o.prototype, "nodeType") : null, b = o && o.prototype ? R(o.prototype, "nodeName") : null, x = o && o.prototype ? R(o.prototype, "ownerDocument") : null;
	if (typeof a == "function") {
		let e = n.createElement("template");
		e.content && e.content.ownerDocument && (n = e.content.ownerDocument);
	}
	let S, C = "", ee, te = !1, w = 0, ne = function() {
		if (w > 0) throw Pe("A configured TRUSTED_TYPES_POLICY callback (createHTML or createScriptURL) must not call DOMPurify.sanitize, as that causes infinite recursion. Do not pass a policy whose callbacks wrap DOMPurify as TRUSTED_TYPES_POLICY; see the \"DOMPurify and Trusted Types\" section of the README.");
	}, T = function(e) {
		ne(), w++;
		try {
			return S.createHTML(e);
		} finally {
			w--;
		}
	}, re = function(e) {
		ne(), w++;
		try {
			return S.createScriptURL(e);
		} finally {
			w--;
		}
	}, ie = function() {
		return te ||= (ee = dt(u, i), !0), ee;
	}, ae = n, E = ae.implementation, oe = ae.createNodeIterator, se = ae.createDocumentFragment, ce = ae.getElementsByTagName, D = r.importNode, O = ft();
	t.isSupported = typeof ue == "function" && typeof g == "function" && E && E.createHTMLDocument !== void 0;
	let le = Xe, de = Ze, fe = Qe, pe = $e, me = et, ge = nt, _e = rt, ve = at, je = tt, j = null, Me = I({}, [
		...ze,
		...Be,
		...Ve,
		...Ue,
		...Ge
	]), M = null, Ne = I({}, [
		...Ke,
		...qe,
		...Je,
		...Ye
	]), F = Object.seal(he(null, {
		tagNameCheck: {
			writable: !0,
			configurable: !1,
			enumerable: !0,
			value: null
		},
		attributeNameCheck: {
			writable: !0,
			configurable: !1,
			enumerable: !0,
			value: null
		},
		allowCustomizedBuiltInElements: {
			writable: !0,
			configurable: !1,
			enumerable: !0,
			value: !1
		}
	})), Fe = null, Ie = null, ht = Object.seal(he(null, {
		tagCheck: {
			writable: !0,
			configurable: !1,
			enumerable: !0,
			value: null
		},
		attributeCheck: {
			writable: !0,
			configurable: !1,
			enumerable: !0,
			value: null
		}
	})), gt = !0, B = !0, _t = !1, vt = !0, V = !1, H = !0, yt = !1, U = !1, bt = null, xt = null, St = !1, W = !1, Ct = !1, wt = !1, Tt = !0, Et = !1, Dt = "user-content-", Ot = !0, kt = !1, At = {}, G = null, jt = I({}, /* @__PURE__ */ "annotation-xml.audio.colgroup.desc.foreignobject.head.iframe.math.mi.mn.mo.ms.mtext.noembed.noframes.noscript.plaintext.script.selectedcontent.style.svg.template.thead.title.video.xmp".split(".")), Mt = null, Nt = I({}, [
		"audio",
		"video",
		"img",
		"source",
		"image",
		"track"
	]), Pt = null, Ft = I({}, [
		"alt",
		"class",
		"for",
		"id",
		"label",
		"name",
		"pattern",
		"placeholder",
		"role",
		"summary",
		"title",
		"value",
		"style",
		"xmlns"
	]), It = "http://www.w3.org/1998/Math/MathML", Lt = "http://www.w3.org/2000/svg", K = "http://www.w3.org/1999/xhtml", Rt = K, zt = !1, Bt = null, Vt = I({}, [
		It,
		Lt,
		K
	], Ee), Ht = k([
		"mi",
		"mo",
		"mn",
		"ms",
		"mtext"
	]), Ut = I({}, Ht), Wt = k(["annotation-xml"]), q = I({}, Wt), Gt = I({}, [
		"title",
		"style",
		"font",
		"a",
		"script"
	]), Kt = null, qt = ["application/xhtml+xml", "text/html"], J = null, Jt = null, Yt = n.createElement("form"), Xt = function(e) {
		return e instanceof RegExp || e instanceof Function;
	}, Zt = function() {
		let e = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : {};
		if (Jt && Jt === e) return;
		(!e || typeof e != "object") && (e = {}), e = L(e), Kt = qt.indexOf(e.PARSER_MEDIA_TYPE) === -1 ? "text/html" : e.PARSER_MEDIA_TYPE, J = Kt === "application/xhtml+xml" ? Ee : Te, j = pt(e, "ALLOWED_TAGS", Me, { transform: J }), M = pt(e, "ALLOWED_ATTR", Ne, { transform: J }), Bt = pt(e, "ALLOWED_NAMESPACES", Vt, { transform: Ee }), Pt = pt(e, "ADD_URI_SAFE_ATTR", Ft, {
			transform: J,
			base: Ft
		}), Mt = pt(e, "ADD_DATA_URI_TAGS", Nt, {
			transform: J,
			base: Nt
		}), G = pt(e, "FORBID_CONTENTS", jt, { transform: J }), Fe = pt(e, "FORBID_TAGS", L({}), { transform: J }), Ie = pt(e, "FORBID_ATTR", L({}), { transform: J }), At = N(e, "USE_PROFILES") ? e.USE_PROFILES && typeof e.USE_PROFILES == "object" ? L(e.USE_PROFILES) : e.USE_PROFILES : !1, gt = e.ALLOW_ARIA_ATTR !== !1, B = e.ALLOW_DATA_ATTR !== !1, _t = e.ALLOW_UNKNOWN_PROTOCOLS || !1, vt = e.ALLOW_SELF_CLOSE_IN_ATTR !== !1, V = e.SAFE_FOR_TEMPLATES || !1, H = e.SAFE_FOR_XML !== !1, yt = e.WHOLE_DOCUMENT || !1, W = e.RETURN_DOM || !1, Ct = e.RETURN_DOM_FRAGMENT || !1, wt = e.RETURN_TRUSTED_TYPE || !1, St = e.FORCE_BODY || !1, Tt = e.SANITIZE_DOM !== !1, Et = e.SANITIZE_NAMED_PROPS || !1, Ot = e.KEEP_CONTENT !== !1, kt = e.IN_PLACE || !1, je = Re(e.ALLOWED_URI_REGEXP) ? e.ALLOWED_URI_REGEXP : tt, Rt = typeof e.NAMESPACE == "string" ? e.NAMESPACE : K, Ut = N(e, "MATHML_TEXT_INTEGRATION_POINTS") && e.MATHML_TEXT_INTEGRATION_POINTS && typeof e.MATHML_TEXT_INTEGRATION_POINTS == "object" ? L(e.MATHML_TEXT_INTEGRATION_POINTS) : I({}, Ht), q = N(e, "HTML_INTEGRATION_POINTS") && e.HTML_INTEGRATION_POINTS && typeof e.HTML_INTEGRATION_POINTS == "object" ? L(e.HTML_INTEGRATION_POINTS) : I({}, Wt);
		let t = N(e, "CUSTOM_ELEMENT_HANDLING") && e.CUSTOM_ELEMENT_HANDLING && typeof e.CUSTOM_ELEMENT_HANDLING == "object" ? L(e.CUSTOM_ELEMENT_HANDLING) : he(null);
		if (F = he(null), N(t, "tagNameCheck") && Xt(t.tagNameCheck) && (F.tagNameCheck = t.tagNameCheck), N(t, "attributeNameCheck") && Xt(t.attributeNameCheck) && (F.attributeNameCheck = t.attributeNameCheck), N(t, "allowCustomizedBuiltInElements") && typeof t.allowCustomizedBuiltInElements == "boolean" && (F.allowCustomizedBuiltInElements = t.allowCustomizedBuiltInElements), A(F), V && (B = !1), Ct && (W = !0), At && (j = I({}, Ge), M = he(null), At.html === !0 && (I(j, ze), I(M, Ke)), At.svg === !0 && (I(j, Be), I(M, qe), I(M, Ye)), At.svgFilters === !0 && (I(j, Ve), I(M, qe), I(M, Ye)), At.mathMl === !0 && (I(j, Ue), I(M, Je), I(M, Ye))), ht.tagCheck = null, ht.attributeCheck = null, N(e, "ADD_TAGS") && (typeof e.ADD_TAGS == "function" ? ht.tagCheck = e.ADD_TAGS : we(e.ADD_TAGS) && (j === Me && (j = L(j)), I(j, e.ADD_TAGS, J))), N(e, "ADD_ATTR") && (typeof e.ADD_ATTR == "function" ? ht.attributeCheck = e.ADD_ATTR : we(e.ADD_ATTR) && (M === Ne && (M = L(M)), I(M, e.ADD_ATTR, J))), N(e, "ADD_URI_SAFE_ATTR") && we(e.ADD_URI_SAFE_ATTR) && I(Pt, e.ADD_URI_SAFE_ATTR, J), N(e, "FORBID_CONTENTS") && we(e.FORBID_CONTENTS) && (G === jt && (G = L(G)), I(G, e.FORBID_CONTENTS, J)), N(e, "ADD_FORBID_CONTENTS") && we(e.ADD_FORBID_CONTENTS) && (G === jt && (G = L(G)), I(G, e.ADD_FORBID_CONTENTS, J)), Ot && (j["#text"] = !0), yt && I(j, [
			"html",
			"head",
			"body"
		]), j.table && (I(j, ["tbody"]), delete Fe.tbody), e.TRUSTED_TYPES_POLICY) {
			if (typeof e.TRUSTED_TYPES_POLICY.createHTML != "function") throw Pe("TRUSTED_TYPES_POLICY configuration option must provide a \"createHTML\" hook.");
			if (typeof e.TRUSTED_TYPES_POLICY.createScriptURL != "function") throw Pe("TRUSTED_TYPES_POLICY configuration option must provide a \"createScriptURL\" hook.");
			let t = S;
			S = e.TRUSTED_TYPES_POLICY;
			try {
				C = T("");
			} catch (e) {
				throw S = t, e;
			}
		} else e.TRUSTED_TYPES_POLICY === null ? (S = void 0, C = "") : (S === void 0 && (S = ie()), S && typeof C == "string" && (C = T("")));
		k && k(e), Jt = e;
	}, Qt = I({}, [
		...Be,
		...Ve,
		...He
	]), $t = I({}, [...Ue, ...We]), en = function(e, t, n) {
		return t.namespaceURI === K ? e === "svg" : t.namespaceURI === It ? e === "svg" && (n === "annotation-xml" || Ut[n]) : !!Qt[e];
	}, tn = function(e, t, n) {
		return t.namespaceURI === K ? e === "math" : t.namespaceURI === Lt ? e === "math" && q[n] : !!$t[e];
	}, nn = function(e, t, n) {
		return t.namespaceURI === Lt && !q[n] || t.namespaceURI === It && !Ut[n] ? !1 : !$t[e] && (Gt[e] || !Qt[e]);
	}, rn = function(e) {
		let t = g(e);
		(!t || !t.tagName) && (t = {
			namespaceURI: Rt,
			tagName: "template"
		});
		let n = Te(e.tagName), r = Te(t.tagName);
		return Bt[e.namespaceURI] ? e.namespaceURI === Lt ? en(n, t, r) : e.namespaceURI === It ? tn(n, t, r) : e.namespaceURI === K ? nn(n, t, r) : !!(Kt === "application/xhtml+xml" && Bt[e.namespaceURI]) : !1;
	}, an = function(e) {
		Se(t.removed, { element: e });
		try {
			g(e).removeChild(e);
		} catch {
			if (p(e), !g(e)) throw Pe("a node selected for removal could not be detached from its tree and cannot be safely returned; refusing to sanitize in place");
		}
	}, on = function(e) {
		ln(e);
		let t = h(e);
		if (t) {
			let e = [];
			ye(t, (t) => {
				Se(e, t);
			}), ye(e, (e) => {
				try {
					p(e);
				} catch {}
			});
		}
		let n = v(e);
		if (n) for (let t = n.length - 1; t >= 0; --t) {
			let r = n[t], i = r && r.name;
			if (typeof i == "string") try {
				e.removeAttribute(i);
			} catch {}
		}
	}, sn = function(e, n) {
		try {
			Se(t.removed, {
				attribute: n.getAttributeNode(e),
				from: n
			});
		} catch {
			Se(t.removed, {
				attribute: null,
				from: n
			});
		}
		if (n.removeAttribute(e), e === "is") if (W || Ct) try {
			an(n);
		} catch {}
		else try {
			n.setAttribute(e, "");
		} catch {}
	}, cn = function(e) {
		let t = v(e);
		if (t) for (let n = t.length - 1; n >= 0; --n) {
			let r = t[n], i = r && r.name;
			if (!(typeof i != "string" || M[J(i)])) try {
				e.removeAttribute(i);
			} catch {}
		}
	}, ln = function(e) {
		let t = [e];
		for (; t.length > 0;) {
			let e = t.pop();
			(y ? y(e) : e.nodeType) === z.element && cn(e);
			let n = h(e);
			if (n) for (let e = n.length - 1; e >= 0; --e) t.push(n[e]);
		}
	}, un = function(e) {
		if (!H) return;
		let t = [e];
		for (; t.length > 0;) {
			let e = t.pop(), n = y ? y(e) : e.nodeType;
			if (n === z.processingInstruction || n === z.comment && P(st, e.data)) {
				try {
					p(e);
				} catch {}
				continue;
			}
			if (n === z.element) {
				let t = e, n = J(b ? b(e) : e.nodeName);
				try {
					t.hasAttribute && t.hasAttribute("patchsrc") && t.removeAttribute("patchsrc"), t.hasAttribute && t.hasAttribute("for") && n !== "label" && n !== "output" && t.removeAttribute("for");
				} catch {}
			}
			let r = h(e);
			if (r) for (let e = r.length - 1; e >= 0; --e) t.push(r[e]);
		}
	}, dn = function(e) {
		let t = null, r = null;
		if (St) e = "<remove></remove>" + e;
		else {
			let t = De(e, /^[\r\n\t ]+/);
			r = t && t[0];
		}
		Kt === "application/xhtml+xml" && Rt === K && (e = "<html xmlns=\"http://www.w3.org/1999/xhtml\"><head></head><body>" + e + "</body></html>");
		let i = S ? T(e) : e;
		if (Rt === K) try {
			t = new l().parseFromString(i, Kt);
		} catch {}
		if (!t || !t.documentElement) {
			t = E.createDocument(Rt, "template", null);
			try {
				t.documentElement.innerHTML = zt ? C : i;
			} catch {}
		}
		let a = t.body || t.documentElement;
		return e && r && a.insertBefore(n.createTextNode(r), a.childNodes[0] || null), Rt === K ? ce.call(t, yt ? "html" : "body")[0] : yt ? t.documentElement : a;
	}, fn = function(e) {
		let t = x ? x(e) : e.ownerDocument;
		return oe.call(t || e, e, c.SHOW_ELEMENT | c.SHOW_COMMENT | c.SHOW_TEXT | c.SHOW_PROCESSING_INSTRUCTION | c.SHOW_CDATA_SECTION, null);
	}, pn = function(e) {
		return e = Oe(e, le, " "), e = Oe(e, de, " "), e = Oe(e, fe, " "), e;
	}, mn = function(e) {
		e.normalize();
		let t = x ? x(e) : e.ownerDocument, n = oe.call(t || e, e, c.SHOW_TEXT | c.SHOW_COMMENT | c.SHOW_CDATA_SECTION | c.SHOW_PROCESSING_INSTRUCTION, null), r = n.nextNode();
		for (; r;) r.data = pn(r.data), r = n.nextNode();
		let i = e.querySelectorAll?.call(e, "template");
		i && ye(i, (e) => {
			gn(e.content) && mn(e.content);
		});
	}, hn = function(e) {
		let t = b ? b(e) : null;
		return typeof t != "string" || J(t) !== "form" ? !1 : typeof e.nodeName != "string" || typeof e.textContent != "string" || typeof e.removeChild != "function" || e.attributes !== v(e) || typeof e.removeAttribute != "function" || typeof e.setAttribute != "function" || typeof e.namespaceURI != "string" || typeof e.insertBefore != "function" || typeof e.hasChildNodes != "function" || e.nodeType !== y(e) || e.childNodes !== h(e);
	}, gn = function(e) {
		if (!y || typeof e != "object" || !e) return !1;
		try {
			return y(e) === z.documentFragment;
		} catch {
			return !1;
		}
	}, _n = function(e) {
		if (!y || typeof e != "object" || !e) return !1;
		try {
			return typeof y(e) == "number";
		} catch {
			return !1;
		}
	};
	function Y(e, n, r) {
		e.length !== 0 && ye(e, (e) => {
			e.call(t, n, r, Jt);
		});
	}
	let vn = function(e, t) {
		return !!(H && e.hasChildNodes() && !_n(e.firstElementChild) && P(ot, e.textContent) && P(ot, e.innerHTML) || H && e.namespaceURI === K && t === "style" && _n(e.firstElementChild) || e.nodeType === z.processingInstruction || H && e.nodeType === z.comment && P(st, e.data));
	}, yn = function(e, t, n) {
		if (!Fe[t] && wn(t) && (F.tagNameCheck instanceof RegExp && P(F.tagNameCheck, t) || F.tagNameCheck instanceof Function && F.tagNameCheck(t))) return !1;
		if (Ot && !G[t]) {
			let t = g(e), r = h(e);
			if (r && t) {
				let i = r.length;
				for (let a = i - 1; a >= 0; --a) {
					let i = e === n ? f(r[a], !0) : r[a];
					t.insertBefore(i, m(e));
				}
			}
		}
		return an(e), !0;
	}, bn = function(e, t, n, r) {
		return e.length === 0 ? t : t === n || t === r ? L(t) : t;
	}, xn = function(e, n) {
		if (Y(O.beforeSanitizeElements, e, null), e !== n && g(e) === null) return kt && ln(e), !0;
		if (hn(e)) return an(e), !0;
		let r = J(b ? b(e) : e.nodeName);
		if (j = bn(O.uponSanitizeElement, j, Me, bt), Y(O.uponSanitizeElement, e, {
			tagName: r,
			allowedTags: j
		}), e !== n && g(e) === null) return kt && ln(e), !0;
		if (vn(e, r)) return an(e), !0;
		if (Fe[r] || !(ht.tagCheck instanceof Function && ht.tagCheck(r)) && !j[r]) {
			let t = yn(e, r, n);
			return t === !1 && Y(O.afterSanitizeElements, e, null), t;
		}
		if ((y ? y(e) : e.nodeType) === z.element && !rn(e) || (r === "noscript" || r === "noembed" || r === "noframes") && P(ct, e.innerHTML)) return an(e), !0;
		if (V && e.nodeType === z.text) {
			let n = pn(e.textContent);
			e.textContent !== n && (Se(t.removed, { element: e.cloneNode() }), e.textContent = n);
		}
		return Y(O.afterSanitizeElements, e, null), !1;
	}, Sn = function(e, t, r) {
		if (Ie[t] || H && t === "patchsrc" || H && t === "for" && e !== "label" && e !== "output" || Tt && (t === "id" || t === "name") && (r in n || r in Yt)) return !1;
		let i = M[t] || ht.attributeCheck instanceof Function && ht.attributeCheck(t, e);
		if (!(B && P(pe, t)) && !(gt && P(me, t))) {
			if (!i) {
				if (!(wn(e) && (F.tagNameCheck instanceof RegExp && P(F.tagNameCheck, e) || F.tagNameCheck instanceof Function && F.tagNameCheck(e)) && (F.attributeNameCheck instanceof RegExp && P(F.attributeNameCheck, t) || F.attributeNameCheck instanceof Function && F.attributeNameCheck(t, e)) || t === "is" && F.allowCustomizedBuiltInElements && (F.tagNameCheck instanceof RegExp && P(F.tagNameCheck, r) || F.tagNameCheck instanceof Function && F.tagNameCheck(r)))) return !1;
			} else if (!Pt[t] && !P(je, Oe(r, _e, "")) && !((t === "src" || t === "xlink:href" || t === "href") && e !== "script" && ke(r, "data:") === 0 && Mt[e]) && !(_t && !P(ge, Oe(r, _e, ""))) && r) return !1;
		}
		return !0;
	}, Cn = I({}, [
		"annotation-xml",
		"color-profile",
		"font-face",
		"font-face-format",
		"font-face-name",
		"font-face-src",
		"font-face-uri",
		"missing-glyph"
	]), wn = function(e) {
		return !Cn[Te(e)] && P(ve, e);
	}, Tn = function(e, t, n, r) {
		if (S && typeof u == "object" && typeof u.getAttributeType == "function" && !n) switch (u.getAttributeType(e, t)) {
			case "TrustedHTML": return T(r);
			case "TrustedScriptURL": return re(r);
		}
		return r;
	}, En = function(e, n, r, i) {
		try {
			r ? e.setAttributeNS(r, n, i) : e.setAttribute(n, i), hn(e) ? an(e) : xe(t.removed);
		} catch {
			sn(n, e);
		}
	}, Dn = function(e) {
		Y(O.beforeSanitizeAttributes, e, null);
		let t = e.attributes;
		if (!t || hn(e)) return;
		M = bn(O.uponSanitizeAttribute, M, Ne, xt);
		let n = {
			attrName: "",
			attrValue: "",
			keepAttr: !0,
			allowedAttributes: M,
			forceKeepAttr: void 0
		}, r = t.length, i = J(e.nodeName);
		for (; r--;) {
			let a = t[r], o = a.name, s = a.namespaceURI, c = a.value, l = J(o), u = c, d = o === "value" ? u : Ae(u);
			if (n.attrName = l, n.attrValue = d, n.keepAttr = !0, n.forceKeepAttr = void 0, Y(O.uponSanitizeAttribute, e, n), d = n.attrValue, Et && (l === "id" || l === "name") && ke(d, Dt) !== 0 && (sn(o, e), d = Dt + d), H && P(/((--!?|])>)|<\/(style|script|title|xmp|textarea|noscript|iframe|noembed|noframes)/i, d)) {
				sn(o, e);
				continue;
			}
			if (l === "attributename" && De(d, "href")) {
				sn(o, e);
				continue;
			}
			if (!n.forceKeepAttr) {
				if (!n.keepAttr) {
					sn(o, e);
					continue;
				}
				if (!vt && P(lt, d)) {
					sn(o, e);
					continue;
				}
				if (V && (d = pn(d)), !Sn(i, l, d)) {
					sn(o, e);
					continue;
				}
				d = Tn(i, l, s, d), d !== u && En(e, o, s, d);
			}
		}
		Y(O.afterSanitizeAttributes, e, null);
	}, X = function(e) {
		let t = null, n = fn(e);
		for (Y(O.beforeSanitizeShadowDOM, e, null); t = n.nextNode();) if (Y(O.uponSanitizeShadowNode, t, null), xn(t, e), Dn(t), gn(t.content) && X(t.content), (y ? y(t) : t.nodeType) === z.element) {
			let e = _(t);
			gn(e) && (On(e), X(e));
		}
		Y(O.afterSanitizeShadowDOM, e, null);
	}, On = function(e) {
		let t = [{
			node: e,
			shadow: null
		}];
		for (; t.length > 0;) {
			let e = t.pop();
			if (e.shadow) {
				X(e.shadow);
				continue;
			}
			let n = e.node, r = (y ? y(n) : n.nodeType) === z.element, i = h(n);
			if (i) for (let e = i.length - 1; e >= 0; --e) t.push({
				node: i[e],
				shadow: null
			});
			if (r) {
				let e = b ? b(n) : null;
				if (typeof e == "string" && J(e) === "template") {
					let e = n.content;
					gn(e) && t.push({
						node: e,
						shadow: null
					});
				}
			}
			if (r) {
				let e = _(n);
				gn(e) && t.push({
					node: null,
					shadow: e
				}, {
					node: e,
					shadow: null
				});
			}
		}
	};
	return t.sanitize = function(e) {
		let n = arguments.length > 1 && arguments[1] !== void 0 ? arguments[1] : {}, i = null, a = null, o = null, s = null;
		if (zt = !e, zt && (e = "<!-->"), typeof e != "string" && !_n(e) && (e = Le(e), typeof e != "string")) throw Pe("dirty is not a string, aborting");
		if (!t.isSupported) return e;
		U ? (j = bt, M = xt) : Zt(n), (O.uponSanitizeElement.length > 0 || O.uponSanitizeAttribute.length > 0) && (j = L(j)), O.uponSanitizeAttribute.length > 0 && (M = L(M)), t.removed = [];
		let c = kt && typeof e != "string" && _n(e);
		if (c) {
			un(e);
			let t = b ? b(e) : e.nodeName;
			if (typeof t == "string") {
				let n = J(t);
				if (!j[n] || Fe[n]) throw on(e), Pe("root node is forbidden and cannot be sanitized in-place");
			}
			if (hn(e)) throw on(e), Pe("root node is clobbered and cannot be sanitized in-place");
			try {
				On(e);
			} catch (t) {
				throw on(e), t;
			}
		} else if (_n(e)) i = dn("<!---->"), a = i.ownerDocument.importNode(e, !0), a.nodeType === z.element && a.nodeName === "BODY" || a.nodeName === "HTML" ? i = a : i.appendChild(a), On(a);
		else {
			if (!W && !V && !yt && e.indexOf("<") === -1) return S && wt ? T(e) : e;
			if (i = dn(e), !i) return W ? null : wt ? C : "";
		}
		i && St && an(i.firstChild);
		let l = c ? e : i;
		try {
			let e = fn(l);
			for (; o = e.nextNode();) xn(o, l), Dn(o), gn(o.content) && X(o.content);
		} catch (n) {
			throw c && (on(e), ye(t.removed, (e) => {
				e.element && ln(e.element);
			})), n;
		}
		if (c) return ye(t.removed, (e) => {
			e.element && ln(e.element);
		}), V && mn(e), e;
		if (W) {
			if (V && mn(i), Ct) for (s = se.call(i.ownerDocument); i.firstChild;) s.appendChild(i.firstChild);
			else s = i;
			return (M.shadowroot || M.shadowrootmode) && (s = D.call(r, s, !0)), s;
		}
		let u = yt ? i.outerHTML : i.innerHTML;
		return yt && j["!doctype"] && i.ownerDocument && i.ownerDocument.doctype && i.ownerDocument.doctype.name && P(it, i.ownerDocument.doctype.name) && (u = "<!DOCTYPE " + i.ownerDocument.doctype.name + ">\n" + u), V && (u = pn(u)), S && wt ? T(u) : u;
	}, t.setConfig = function() {
		let e = arguments.length > 0 && arguments[0] !== void 0 ? arguments[0] : {};
		Zt(e), U = !0, bt = j, xt = M;
	}, t.clearConfig = function() {
		Jt = null, U = !1, bt = null, xt = null, S = ee, C = "";
	}, t.isValidAttribute = function(e, t, n) {
		Jt || Zt({});
		let r = J(e), i = J(t);
		return Sn(r, i, n);
	}, t.addHook = function(e, t) {
		typeof t == "function" && N(O, e) && Se(O[e], t);
	}, t.removeHook = function(e, t) {
		if (N(O, e)) {
			if (t !== void 0) {
				let n = be(O[e], t);
				return n === -1 ? void 0 : Ce(O[e], n, 1)[0];
			}
			return xe(O[e]);
		}
	}, t.removeHooks = function(e) {
		N(O, e) && (O[e] = []);
	}, t.removeAllHooks = function() {
		O = ft();
	}, t;
}
var ht = mt();
//#endregion
//#region node_modules/.pnpm/marked@18.0.9/node_modules/marked/lib/marked.esm.js
function gt() {
	return {
		async: !1,
		breaks: !1,
		extensions: null,
		gfm: !0,
		hooks: null,
		pedantic: !1,
		renderer: null,
		silent: !1,
		tokenizer: null,
		walkTokens: null
	};
}
var B = gt();
function _t(e) {
	B = e;
}
var vt = { exec: () => null };
function V(e) {
	let t = [];
	return (n) => {
		let r = Math.max(0, Math.min(3, n - 1)), i = t[r];
		return i || (i = e(r), t[r] = i), i;
	};
}
function H(e, t = "") {
	let n = typeof e == "string" ? e : e.source, r = {
		replace: (e, t) => {
			let i = typeof t == "string" ? t : t.source;
			return i = i.replace(U.caret, "$1"), n = n.replace(e, i), r;
		},
		getRegex: () => new RegExp(n, t)
	};
	return r;
}
var yt = ((e = "") => {
	try {
		return !!RegExp("(?<=1)(?<!1)" + e);
	} catch {
		return !1;
	}
})(), U = {
	codeRemoveIndent: /^(?: {1,4}| {0,3}\t)/gm,
	outputLinkReplace: /\\([\[\]])/g,
	indentCodeCompensation: /^(\s+)(?:```)/,
	beginningSpace: /^\s+/,
	endingHash: /#$/,
	startingSpaceChar: /^ /,
	endingSpaceChar: / $/,
	nonSpaceChar: /[^ ]/,
	newLineCharGlobal: /\n/g,
	tabCharGlobal: /\t/g,
	multipleSpaceGlobal: /\s+/g,
	blankLine: /^[ \t]*$/,
	doubleBlankLine: /\n[ \t]*\n[ \t]*$/,
	blockquoteStart: /^ {0,3}>/,
	blockquoteSetextReplace: /\n {0,3}((?:=+|-+) *)(?=\n|$)/g,
	blockquoteSetextReplace2: /^ {0,3}>[ \t]?/gm,
	listReplaceNesting: /^ {1,4}(?=( {4})*[^ ])/g,
	listIsTask: /^\[[ xX]\] +\S/,
	listReplaceTask: /^\[[ xX]\] +/,
	listTaskCheckbox: /\[[ xX]\]/,
	anyLine: /\n.*\n/,
	hrefBrackets: /^<(.*)>$/,
	tableDelimiter: /[:|]/,
	tableAlignChars: /^\||\| *$/g,
	tableRowBlankLine: /\n[ \t]*$/,
	tableAlignRight: /^ *-+: *$/,
	tableAlignCenter: /^ *:-+: *$/,
	tableAlignLeft: /^ *:-+ *$/,
	startATag: /^<a /i,
	endATag: /^<\/a>/i,
	startPreScriptTag: /^<(pre|code|kbd|script)(\s|>)/i,
	endPreScriptTag: /^<\/(pre|code|kbd|script)(\s|>)/i,
	startAngleBracket: /^</,
	endAngleBracket: />$/,
	pedanticHrefTitle: /^([^'"]*[^\s])\s+(['"])(.*)\2/,
	unicodeAlphaNumeric: /[\p{L}\p{N}]/u,
	escapeTest: /[&<>"']/,
	escapeReplace: /[&<>"']/g,
	escapeTestNoEncode: /[<>"']|&(?!(#\d{1,7}|#[Xx][a-fA-F0-9]{1,6}|\w+);)/,
	escapeReplaceNoEncode: /[<>"']|&(?!(#\d{1,7}|#[Xx][a-fA-F0-9]{1,6}|\w+);)/g,
	caret: /(^|[^\[])\^/g,
	percentDecode: /%25/g,
	findPipe: /\|/g,
	splitPipe: / \|/,
	slashPipe: /\\\|/g,
	carriageReturn: /\r\n|\r/g,
	spaceLine: /^ +$/gm,
	notSpaceStart: /^\S*/,
	endingNewline: /\n$/,
	listItemRegex: (e) => RegExp(`^( {0,3}${e})((?:[	 ][^\\n]*)?(?:\\n|$))`),
	nextBulletRegex: V((e) => RegExp(`^ {0,${e}}(?:[*+-]|\\d{1,9}[.)])((?:[ 	][^\\n]*)?(?:\\n|$))`)),
	hrRegex: V((e) => RegExp(`^ {0,${e}}((?:- *){3,}|(?:_ *){3,}|(?:\\* *){3,})(?:\\n+|$)`)),
	fencesBeginRegex: V((e) => RegExp(`^ {0,${e}}(?:\`\`\`|~~~)`)),
	headingBeginRegex: V((e) => RegExp(`^ {0,${e}}#`)),
	htmlBeginRegex: V((e) => RegExp(`^ {0,${e}}<(?:[a-z].*>|!--)`, "i")),
	blockquoteBeginRegex: V((e) => RegExp(`^ {0,${e}}>`))
}, bt = /^(?:[ \t]*(?:\n|$))+/, xt = /^((?: {4}| {0,3}\t)[^\n]+(?:\n(?:[ \t]*(?:\n|$))*)?)+/, St = /^ {0,3}(`{3,}(?=[^`\n]*(?:\n|$))|~{3,})([^\n]*)(?:\n|$)(?:|([\s\S]*?)(?:\n|$))(?: {0,3}\1[~`]* *(?=\n|$)|$)/, W = /^ {0,3}((?:-[\t ]*){3,}|(?:_[ \t]*){3,}|(?:\*[ \t]*){3,})(?:\n+|$)/, Ct = /^ {0,3}(#{1,6})(?=\s|$)(.*)(?:\n+|$)/, wt = / {0,3}(?:[*+-]|\d{1,9}[.)])/, Tt = /^(?!bull |blockCode|fences|blockquote|heading|html|table)((?:.|\n(?!\s*?\n|bull |blockCode|fences|blockquote|heading|html|table))+?)\n {0,3}(=+|-+) *(?:\n+|$)/, Et = H(Tt).replace(/bull/g, wt).replace(/blockCode/g, /(?: {4}| {0,3}\t)/).replace(/fences/g, / {0,3}(?:`{3,}|~{3,})/).replace(/blockquote/g, / {0,3}>/).replace(/heading/g, / {0,3}#{1,6}(?:\s|$)/).replace(/html/g, / {0,3}<[^\n>]+>\n/).replace(/\|table/g, "").getRegex(), Dt = H(Tt).replace(/bull/g, wt).replace(/blockCode/g, /(?: {4}| {0,3}\t)/).replace(/fences/g, / {0,3}(?:`{3,}|~{3,})/).replace(/blockquote/g, / {0,3}>/).replace(/heading/g, / {0,3}#{1,6}(?:\s|$)/).replace(/html/g, / {0,3}<[^\n>]+>\n/).replace(/table/g, / {0,3}\|?(?:[:\- ]*\|)+[\:\- ]*\n/).getRegex(), Ot = /^([^\n]+(?:\n(?!hr|heading|lheading|blockquote|fences|list|html|table|[ \t]+\n)[^\n]+)*)/, kt = /^[^\n]+/, At = /(?!\s*\])(?:\\[\s\S]|[^\[\]\\])+/, G = H(/^ {0,3}\[(label)\]: *(?:\n[ \t]*)?([^<\s][^\s]*|<.*?>)(?:(?: +(?:\n[ \t]*)?| *\n[ \t]*)(title))? *(?:\n+|$)/).replace("label", At).replace("title", /(?:"(?:\\"?|[^"\\])*"|'[^'\n]*(?:\n[^'\n]+)*\n?'|\([^()]*\))/).getRegex(), jt = H(/^(bull)([ \t][^\n]*?)?(?:\n|$)/).replace(/bull/g, wt).getRegex(), Mt = "address|article|aside|base|basefont|blockquote|body|caption|center|col|colgroup|dd|details|dialog|dir|div|dl|dt|fieldset|figcaption|figure|footer|form|frame|frameset|h[1-6]|head|header|hr|html|iframe|legend|li|link|main|menu|menuitem|meta|nav|noframes|ol|optgroup|option|p|param|search|section|summary|table|tbody|td|tfoot|th|thead|title|tr|track|ul", Nt = /<!--(?:-?>|[\s\S]*?(?:-->|$))/, Pt = H("^ {0,3}(?:<(script|pre|style|textarea)[\\s>][\\s\\S]*?(?:</\\1>[^\\n]*\\n*|$)|comment[^\\n]*(\\n+|$)|<\\?[\\s\\S]*?(?:\\?>[^\\n]*\\n*|$)|<![A-Z][\\s\\S]*?(?:>[^\\n]*\\n*|$)|<!\\[CDATA\\[[\\s\\S]*?(?:\\]\\]>[^\\n]*\\n*|$)|</?(tag)(?: +|\\n|/?>)[\\s\\S]*?(?:(?:\\n[ 	]*)+\\n|$)|<(?!script|pre|style|textarea)([a-z][\\w-]*)(?:attribute)*? */?>(?=[ \\t]*(?:\\n|$))[\\s\\S]*?(?:(?:\\n[ 	]*)+\\n|$)|</(?!script|pre|style|textarea)[a-z][\\w-]*\\s*>(?=[ \\t]*(?:\\n|$))[\\s\\S]*?(?:(?:\\n[ 	]*)+\\n|$))", "i").replace("comment", Nt).replace("tag", Mt).replace("attribute", / +[a-zA-Z:_][\w.:-]*(?: *= *"[^"\n]*"| *= *'[^'\n]*'| *= *[^\s"'=<>`]+)?/).getRegex(), Ft = (e) => H(Ot).replace("hr", W).replace("heading", " {0,3}#{1,6}(?:\\s|$)").replace("|lheading", "").replace("|table", "").replace("blockquote", " {0,3}>").replace("fences", " {0,3}(?:`{3,}(?=[^`\\n]*\\n)|~~~)[^\\n]*\\n").replace("list", e).replace("html", "</?(?:tag)(?: +|\\n|/?>)|<(?:script|pre|style|textarea|!--)").replace("tag", Mt).getRegex(), It = Ft(/ {0,3}(?:[*+-]|1[.)])[ \t]+[^ \t\n]/), Lt = Ft(/ {0,3}(?:[*+-]|\d{1,9}[.)])(?:[ \t]|\n|$)/), K = {
	blockquote: H(/^( {0,3}> ?(paragraph|[^\n]*)(?:\n|$))+/).replace("paragraph", Lt).getRegex(),
	code: xt,
	def: G,
	fences: St,
	heading: Ct,
	hr: W,
	html: Pt,
	lheading: Et,
	list: jt,
	newline: bt,
	paragraph: It,
	table: vt,
	text: kt
}, Rt = H("^ *([^\\n ].*)\\n {0,3}((?:\\| *)?:?-+:? *(?:\\| *:?-+:? *)*(?:\\| *)?)(?:\\n((?:(?! *\\n|hr|heading|blockquote|code|fences|list|html).*(?:\\n|$))*)\\n*|$)").replace("hr", W).replace("heading", " {0,3}#{1,6}(?:\\s|$)").replace("blockquote", " {0,3}>").replace("code", "(?: {4}| {0,3}	)[^\\n]").replace("fences", " {0,3}(?:`{3,}(?=[^`\\n]*\\n)|~~~)[^\\n]*\\n").replace("list", " {0,3}(?:[*+-]|1[.)])[ \\t]").replace("html", "</?(?:tag)(?: +|\\n|/?>)|<(?:script|pre|style|textarea|!--)").replace("tag", Mt).getRegex(), zt = {
	...K,
	lheading: Dt,
	table: Rt,
	paragraph: H(Ot).replace("hr", W).replace("heading", " {0,3}#{1,6}(?:\\s|$)").replace("|lheading", "").replace("table", Rt).replace("blockquote", " {0,3}>").replace("fences", " {0,3}(?:`{3,}(?=[^`\\n]*\\n)|~~~)[^\\n]*\\n").replace("list", " {0,3}(?:[*+-]|1[.)])[ \\t]+[^ \\t\\n]").replace("html", "</?(?:tag)(?: +|\\n|/?>)|<(?:script|pre|style|textarea|!--)").replace("tag", Mt).getRegex()
}, Bt = {
	...K,
	html: H("^ *(?:comment *(?:\\n|\\s*$)|<(tag)[\\s\\S]+?</\\1> *(?:\\n{2,}|\\s*$)|<tag(?:\"[^\"]*\"|'[^']*'|\\s[^'\"/>\\s]*)*?/?> *(?:\\n{2,}|\\s*$))").replace("comment", Nt).replace(/tag/g, "(?!(?:a|em|strong|small|s|cite|q|dfn|abbr|data|time|code|var|samp|kbd|sub|sup|i|b|u|mark|ruby|rt|rp|bdi|bdo|span|br|wbr|ins|del|img)\\b)\\w+(?!:|[^\\w\\s@]*@)\\b").getRegex(),
	def: /^ *\[([^\]]+)\]: *<?([^\s>]+)>?(?: +(["(][^\n]+[")]))? *(?:\n+|$)/,
	heading: /^(#{1,6})(.*)(?:\n+|$)/,
	fences: vt,
	lheading: /^(.+?)\n {0,3}(=+|-+) *(?:\n+|$)/,
	paragraph: H(Ot).replace("hr", W).replace("heading", " *#{1,6} *[^\n]").replace("lheading", Et).replace("|table", "").replace("blockquote", " {0,3}>").replace("|fences", "").replace("|list", "").replace("|html", "").replace("|tag", "").getRegex()
}, Vt = /^\\([!"#$%&'()*+,\-./:;<=>?@\[\]\\^_`{|}~])/, Ht = /^(`+)([^`]|[^`][\s\S]*?[^`])\1(?!`)/, Ut = /^( {2,}|\\)\n(?!\s*$)/, Wt = /^(`+|[^`])(?:(?= {2,}\n)|[\s\S]*?(?:(?=[\\<!\[`*_]|\b_|$)|[^ ](?= {2,}\n)))/, q = /[\p{P}\p{S}]/u, Gt = /[\s\p{P}\p{S}]/u, Kt = /[^\s\p{P}\p{S}]/u, qt = H(/^((?![*_])punctSpace)/, "u").replace(/punctSpace/g, Gt).getRegex(), J = /[\p{Pi}\p{Ps}"']/u, Jt = /(?!~)[\p{P}\p{S}]/u, Yt = /(?!~)[\s\p{P}\p{S}]/u, Xt = /(?:[^\s\p{P}\p{S}]|~)/u, Zt = H(/link|precode-code|html/, "g").replace("link", /\[(?:[^\[\]`]|(?<a>`+)[^`]+\k<a>(?!`))*?\]\((?:\\[\s\S]|[^\\\(\)]|\((?:\\[\s\S]|[^\\\(\)])*\))*\)/).replace("precode-", yt ? "(?<!`)()" : "(^^|[^`])").replace("code", /(?<b>`+)[^`]+\k<b>(?!`)/).replace("html", /<(?! )[^<>]*?>/).getRegex(), Qt = /^(?:\*+(?:((?!\*)punct)|([^\s*]))?)|^_+(?:((?!_)punct)|([^\s_]))?/, $t = H(Qt, "u").replace(/punct/g, q).getRegex(), en = H(Qt, "u").replace(/punct/g, Jt).getRegex(), tn = H(/^(?:\*+(?:((?!\*)(?!openQuote)punct)|([^\s*]))?)|^_+(?:((?!_)(?!openQuote)punct)|([^\s_]))?/, "u").replace(/openQuote/g, J).replace(/punct/g, q).getRegex(), nn = "^[^_*]*?__[^_*]*?\\*[^_*]*?(?=__)|[^*]+(?=[^*])|(?!\\*)punct(\\*+)(?=[\\s]|$)|notPunctSpace(\\*+)(?!\\*)(?=punctSpace|$)|(?!\\*)punctSpace(\\*+)(?=notPunctSpace)|[\\s](\\*+)(?!\\*)(?=punct)|(?!\\*)punct(\\*+)(?!\\*)(?=punct)|notPunctSpace(\\*+)(?=notPunctSpace)", rn = H(nn, "gu").replace(/notPunctSpace/g, Kt).replace(/punctSpace/g, Gt).replace(/punct/g, q).getRegex(), an = H(nn, "gu").replace(/notPunctSpace/g, Xt).replace(/punctSpace/g, Yt).replace(/punct/g, Jt).getRegex(), on = H("^[^_*]*?__[^_*]*?\\*[^_*]*?(?=__)|[^*]+(?=[^*])|(?!\\*)punct(\\*+)(?=[\\s]|$)|notPunctSpace(\\*+)(?!\\*)(?=punctSpace|$)|(?!\\*)[\\s](\\*+)(?=notPunctSpace)|[\\s](\\*+)(?!\\*)(?=punct)|(?!\\*)punct(\\*+)(?!\\*)(?=punct)|(?:(?!\\*)punct|notPunctSpace)(\\*+)(?!\\*)(?=notPunctSpace)", "gu").replace(/notPunctSpace/g, Kt).replace(/punctSpace/g, Gt).replace(/punct/g, q).getRegex(), sn = H("^[^_*]*?\\*\\*[^_*]*?_[^_*]*?(?=\\*\\*)|[^_]+(?=[^_])|(?!_)punct(_+)(?=[\\s]|$)|notPunctSpace(_+)(?!_)(?=punctSpace|$)|(?!_)punctSpace(_+)(?=notPunctSpace)|[\\s](_+)(?!_)(?=punct)|(?!_)punct(_+)(?!_)(?=punct)", "gu").replace(/notPunctSpace/g, Kt).replace(/punctSpace/g, Gt).replace(/punct/g, q).getRegex(), cn = H("^[^_*]*?\\*\\*[^_*]*?_[^_*]*?(?=\\*\\*)|[^_]+(?=[^_])|(?!_)punct(_+)(?=[\\s]|$)|notPunctSpace(_+)(?!_)(?=punctSpace|$)|(?!_)[\\s](_+)(?=notPunctSpace)|[\\s](_+)(?!_)(?=punct)|(?!_)punct(_+)(?!_)(?=punct)|(?:(?!_)punct|notPunctSpace)(_+)(?!_)(?=notPunctSpace)", "gu").replace(/notPunctSpace/g, Kt).replace(/punctSpace/g, Gt).replace(/punct/g, q).getRegex(), ln = H(/^~~?(?:((?!~)punct)|[^\s~])/, "u").replace(/punct/g, q).getRegex(), un = H("^[^~]+(?=[^~])|(?!~)punct(~~?)(?=[\\s]|$)|notPunctSpace(~~?)(?!~)(?=punctSpace|$)|(?!~)punctSpace(~~?)(?=notPunctSpace)|[\\s](~~?)(?!~)(?=punct)|(?!~)punct(~~?)(?!~)(?=punct)|notPunctSpace(~~?)(?=notPunctSpace)", "gu").replace(/notPunctSpace/g, Kt).replace(/punctSpace/g, Gt).replace(/punct/g, q).getRegex(), dn = H(/\\(punct)/, "gu").replace(/punct/g, q).getRegex(), fn = H(/^<(scheme:[^\s\x00-\x1f<>]*|email)>/).replace("scheme", /[a-zA-Z][a-zA-Z0-9+.-]{1,31}/).replace("email", /[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+(@)[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+(?![-_])/).getRegex(), pn = H(Nt).replace("(?:-->|$)", "-->").getRegex(), mn = H("^comment|^</[a-zA-Z][\\w:-]*\\s*>|^<[a-zA-Z][\\w-]*(?:attribute)*?\\s*/?>|^<\\?[\\s\\S]*?\\?>|^<![a-zA-Z]+\\s[\\s\\S]*?>|^<!\\[CDATA\\[[\\s\\S]*?\\]\\]>").replace("comment", pn).replace("attribute", /\s+[a-zA-Z:_][\w.:-]*(?:\s*=\s*"[^"]*"|\s*=\s*'[^']*'|\s*=\s*[^\s"'=<>`]+)?/).getRegex(), hn = /(?:\[(?:\\[\s\S]|[^\[\]\\])*\]|\\[\s\S]|`+(?!`)[^`]*?`+(?!`)|``+(?=\])|[^\[\]\\`])*?/, gn = H(/^!?\[(label)\]\(\s*(href)(?:(?:[ \t]+(?:\n[ \t]*)?|\n[ \t]*)(title))?\s*\)/).replace("label", hn).replace("href", /<(?:\\.|[^\n<>\\])+>|[^ \t\n\x00-\x1f]+|(?=\))/).replace("title", /"(?:\\"?|[^"\\])*"|'(?:\\'?|[^'\\])*'|\((?:\\\)?|[^)\\])*\)/).getRegex(), _n = H(/^!?\[(label)\]\[(ref)\]/).replace("label", hn).replace("ref", At).getRegex(), Y = H(/^!?\[(ref)\](?:\[\])?/).replace("ref", At).getRegex(), vn = H("reflink|nolink(?!\\()", "g").replace("reflink", _n).replace("nolink", Y).getRegex(), yn = /[hH][tT][tT][pP][sS]?|[fF][tT][pP]/, bn = {
	_backpedal: vt,
	anyPunctuation: dn,
	autolink: fn,
	blockSkip: Zt,
	br: Ut,
	code: Ht,
	del: vt,
	delLDelim: vt,
	delRDelim: vt,
	emStrongLDelim: $t,
	emStrongRDelimAst: rn,
	emStrongRDelimUnd: sn,
	escape: Vt,
	link: gn,
	nolink: Y,
	punctuation: qt,
	reflink: _n,
	reflinkSearch: vn,
	tag: mn,
	text: Wt,
	url: vt
}, xn = {
	...bn,
	emStrongLDelim: tn,
	emStrongRDelimAst: on,
	emStrongRDelimUnd: cn,
	link: H(/^!?\[(label)\]\((.*?)\)/).replace("label", hn).getRegex(),
	reflink: H(/^!?\[(label)\]\s*\[([^\]]*)\]/).replace("label", hn).getRegex()
}, Sn = {
	...bn,
	emStrongRDelimAst: an,
	emStrongLDelim: en,
	delLDelim: ln,
	delRDelim: un,
	url: H(/^((?:protocol):\/\/|www\.)(?:[a-zA-Z0-9\-]+\.?)+[^\s<]*|^email/).replace("protocol", yn).replace("email", /[A-Za-z0-9._+-]+(@)[a-zA-Z0-9-_]+(?:\.[a-zA-Z0-9-_]*[a-zA-Z0-9])+(?![-_])/).getRegex(),
	_backpedal: /(?:[^?!.,:;*_'"~()&]+|\([^)]*\)|&(?![a-zA-Z0-9]+;$)|[?!.,:;*_'"~)]+(?!$))+/,
	del: /^(~~?)(?=[^\s~])((?:\\[\s\S]|[^\\])*?(?:\\[\s\S]|[^\s~\\]))\1(?=[^~]|$)/,
	text: H(/^(`+|~+|[^`~])(?:(?=[`~])|(?= {2,}\n)|(?=[a-zA-Z0-9.!#$%&'*+\/=?_`{\|}~-]+@)|[\s\S]*?(?:(?=[\\<!\[`*~_]|\b_|protocol:\/\/|www\.|$)|[^ ](?= {2,}\n)|[^a-zA-Z0-9.!#$%&'*+\/=?_`{\|}~-](?=[a-zA-Z0-9.!#$%&'*+\/=?_`{\|}~-]+@)))/).replace("protocol", yn).getRegex()
}, Cn = {
	...Sn,
	br: H(Ut).replace("{2,}", "*").getRegex(),
	text: H(Sn.text).replace("\\b_", "\\b_| {2,}\\n").replace(/\{2,\}/g, "*").getRegex()
}, wn = {
	normal: K,
	gfm: zt,
	pedantic: Bt
}, Tn = {
	normal: bn,
	gfm: Sn,
	breaks: Cn,
	pedantic: xn
}, En = {
	"&": "&amp;",
	"<": "&lt;",
	">": "&gt;",
	"\"": "&quot;",
	"'": "&#39;"
}, Dn = (e) => En[e];
function X(e, t) {
	if (t) {
		if (U.escapeTest.test(e)) return e.replace(U.escapeReplace, Dn);
	} else if (U.escapeTestNoEncode.test(e)) return e.replace(U.escapeReplaceNoEncode, Dn);
	return e;
}
function On(e) {
	try {
		e = encodeURI(e).replace(U.percentDecode, "%");
	} catch {
		return null;
	}
	return e;
}
function kn(e, t) {
	let n = e.replace(U.findPipe, (e, t, n) => {
		let r = !1, i = t;
		for (; --i >= 0 && n[i] === "\\";) r = !r;
		return r ? "|" : " |";
	}).split(U.splitPipe), r = 0;
	if (n[0].trim() || n.shift(), n.length > 0 && !n.at(-1)?.trim() && n.pop(), t) if (n.length > t) n.splice(t);
	else for (; n.length < t;) n.push("");
	for (; r < n.length; r++) n[r] = n[r].trim().replace(U.slashPipe, "|");
	return n;
}
function An(e, t, n) {
	let r = e.length;
	if (r === 0) return "";
	let i = 0;
	for (; i < r;) {
		let a = e.charAt(r - i - 1);
		if (a === t && !n) i++;
		else if (a !== t && n) i++;
		else break;
	}
	return e.slice(0, r - i);
}
function jn(e) {
	let t = e.split("\n"), n = t.length - 1;
	for (; n >= 0 && U.blankLine.test(t[n]);) n--;
	return t.length - n <= 2 ? e : t.slice(0, n + 1).join("\n");
}
function Mn(e, t) {
	if (e.indexOf(t[1]) === -1) return -1;
	let n = 0;
	for (let r = 0; r < e.length; r++) if (e[r] === "\\") r++;
	else if (e[r] === t[0]) n++;
	else if (e[r] === t[1] && (n--, n < 0)) return r;
	return n > 0 ? -2 : -1;
}
function Nn(e, t = 0) {
	let n = t, r = "";
	for (let t of e) if (t === "	") {
		let e = 4 - n % 4;
		r += " ".repeat(e), n += e;
	} else r += t, n++;
	return r;
}
function Pn(e, t, n, r, i) {
	let a = t.href, o = t.title || null, s = e[1].replace(i.other.outputLinkReplace, "$1");
	r.state.inLink = !0;
	let c = {
		type: e[0].charAt(0) === "!" ? "image" : "link",
		raw: n,
		href: a,
		title: o,
		text: s,
		tokens: r.inlineTokens(s)
	};
	return r.state.inLink = !1, c;
}
function Fn(e, t, n) {
	let r = e.match(n.other.indentCodeCompensation);
	if (r === null) return t;
	let i = r[1];
	return t.split("\n").map((e) => {
		let t = e.match(n.other.beginningSpace);
		if (t === null) return e;
		let [r] = t;
		return r.length >= i.length ? e.slice(i.length) : e;
	}).join("\n");
}
var In = class {
	options;
	rules;
	lexer;
	constructor(e) {
		this.options = e || B;
	}
	space(e) {
		let t = this.rules.block.newline.exec(e);
		if (t && t[0].length > 0) return {
			type: "space",
			raw: t[0]
		};
	}
	code(e) {
		let t = this.rules.block.code.exec(e);
		if (t) {
			let e = this.options.pedantic ? t[0] : jn(t[0]);
			return {
				type: "code",
				raw: e,
				codeBlockStyle: "indented",
				text: e.replace(this.rules.other.codeRemoveIndent, "")
			};
		}
	}
	fences(e) {
		let t = this.rules.block.fences.exec(e);
		if (t) {
			let e = t[0], n = Fn(e, t[3] || "", this.rules);
			return {
				type: "code",
				raw: e,
				lang: t[2] ? t[2].trim().replace(this.rules.inline.anyPunctuation, "$1") : t[2],
				text: n
			};
		}
	}
	heading(e) {
		let t = this.rules.block.heading.exec(e);
		if (t) {
			let e = t[2].trim();
			if (this.rules.other.endingHash.test(e)) {
				let t = An(e, "#");
				(this.options.pedantic || !t || this.rules.other.endingSpaceChar.test(t)) && (e = t.trim());
			}
			return {
				type: "heading",
				raw: An(t[0], "\n"),
				depth: t[1].length,
				text: e,
				tokens: this.lexer.inline(e)
			};
		}
	}
	hr(e) {
		let t = this.rules.block.hr.exec(e);
		if (t) return {
			type: "hr",
			raw: An(t[0], "\n")
		};
	}
	blockquote(e) {
		let t = this.rules.block.blockquote.exec(e);
		if (t) {
			let e = An(t[0], "\n").split("\n"), n = "", r = "", i = [];
			for (; e.length > 0;) {
				let t = !1, a = [], o;
				for (o = 0; o < e.length; o++) if (this.rules.other.blockquoteStart.test(e[o])) a.push(e[o]), t = !0;
				else if (!t) a.push(e[o]);
				else break;
				e = e.slice(o);
				let s = a.join("\n"), c = s.replace(this.rules.other.blockquoteSetextReplace, "\n    $1").replace(this.rules.other.blockquoteSetextReplace2, "");
				n = n ? `${n}
${s}` : s, r = r ? `${r}
${c}` : c;
				let l = this.lexer.state.top;
				if (this.lexer.state.top = !0, this.lexer.blockTokens(c, i, !0), this.lexer.state.top = l, e.length === 0) break;
				let u = i.at(-1);
				if (u?.type === "code") break;
				if (u?.type === "blockquote") {
					let t = u, a = e.join("\n"), o = t.raw + "\n" + a.replace(this.rules.other.blockquoteSetextReplace2, ""), s = this.blockquote(o);
					i[i.length - 1] = s, n = `${n}
${a}`, r = r.substring(0, r.length - t.text.length) + s.text;
					break;
				}
				if (u?.type === "list") {
					let t = u, a = t.raw + "\n" + e.join("\n"), o = this.list(a);
					i[i.length - 1] = o, n = n.substring(0, n.length - u.raw.length) + o.raw, r = r.substring(0, r.length - t.raw.length) + o.raw, e = a.substring(i.at(-1).raw.length).split("\n");
					continue;
				}
			}
			return {
				type: "blockquote",
				raw: n,
				tokens: i,
				text: r
			};
		}
	}
	list(e) {
		let t = this.rules.block.list.exec(e);
		if (t) {
			let n = t[1].trim(), r = n.length > 1, i = {
				type: "list",
				raw: "",
				ordered: r,
				start: r ? +n.slice(0, -1) : "",
				loose: !1,
				items: []
			};
			n = r ? `\\d{1,9}\\${n.slice(-1)}` : `\\${n}`, this.options.pedantic && (n = r ? n : "[*+-]");
			let a = this.rules.other.listItemRegex(n), o = !1;
			for (; e;) {
				let n = !1, r = "", s = "";
				if (!(t = a.exec(e)) || this.rules.block.hr.test(e)) break;
				r = t[0], e = e.substring(r.length);
				let c = Nn(t[2].split("\n", 1)[0], t[1].length), l = e.split("\n", 1)[0], u = !c.trim(), d = 0;
				if (this.options.pedantic ? (d = 2, s = c.trimStart()) : u ? d = t[1].length + 1 : (d = c.search(this.rules.other.nonSpaceChar), d = d > 4 ? 1 : d, s = c.slice(d), d += t[1].length), u && this.rules.other.blankLine.test(l) && (r += l + "\n", e = e.substring(l.length + 1), n = !0), !n) {
					let t = this.rules.other.nextBulletRegex(d), n = this.rules.other.hrRegex(d), i = this.rules.other.fencesBeginRegex(d), a = this.rules.other.headingBeginRegex(d), o = this.rules.other.htmlBeginRegex(d), f = this.rules.other.blockquoteBeginRegex(d);
					for (; e;) {
						let p = e.split("\n", 1)[0], m;
						if (l = p, this.options.pedantic ? (l = l.replace(this.rules.other.listReplaceNesting, "  "), m = l) : m = l.replace(this.rules.other.tabCharGlobal, "    "), i.test(l) || a.test(l) || o.test(l) || f.test(l) || t.test(l) || n.test(l)) break;
						if (m.search(this.rules.other.nonSpaceChar) >= d || !l.trim()) s += "\n" + m.slice(d);
						else {
							if (u || c.replace(this.rules.other.tabCharGlobal, "    ").search(this.rules.other.nonSpaceChar) >= 4 || i.test(c) || a.test(c) || n.test(c)) break;
							s += "\n" + l;
						}
						u = !l.trim(), r += p + "\n", e = e.substring(p.length + 1), c = m.slice(d);
					}
				}
				i.loose || (o ? i.loose = !0 : this.rules.other.doubleBlankLine.test(r) && (o = !0)), i.items.push({
					type: "list_item",
					raw: r,
					task: !!this.options.gfm && this.rules.other.listIsTask.test(s),
					loose: !1,
					text: s,
					tokens: []
				}), i.raw += r;
			}
			let s = i.items.at(-1);
			if (s) s.raw = s.raw.trimEnd(), s.text = s.text.trimEnd();
			else return;
			i.raw = i.raw.trimEnd();
			for (let e of i.items) {
				this.lexer.state.top = !1, e.tokens = this.lexer.blockTokens(e.text, []);
				let t = e.tokens[0];
				if (e.task && (t?.type === "text" || t?.type === "paragraph")) {
					e.text = e.text.replace(this.rules.other.listReplaceTask, ""), t.raw = t.raw.replace(this.rules.other.listReplaceTask, ""), t.text = t.text.replace(this.rules.other.listReplaceTask, "");
					for (let e = this.lexer.inlineQueue.length - 1; e >= 0; e--) if (this.rules.other.listIsTask.test(this.lexer.inlineQueue[e].src)) {
						this.lexer.inlineQueue[e].src = this.lexer.inlineQueue[e].src.replace(this.rules.other.listReplaceTask, "");
						break;
					}
					let n = this.rules.other.listTaskCheckbox.exec(e.raw);
					if (n) {
						let t = {
							type: "checkbox",
							raw: n[0] + " ",
							checked: n[0] !== "[ ]"
						};
						e.checked = t.checked, i.loose ? e.tokens[0] && ["paragraph", "text"].includes(e.tokens[0].type) && "tokens" in e.tokens[0] && e.tokens[0].tokens ? (e.tokens[0].raw = t.raw + e.tokens[0].raw, e.tokens[0].text = t.raw + e.tokens[0].text, e.tokens[0].tokens.unshift(t)) : e.tokens.unshift({
							type: "paragraph",
							raw: t.raw,
							text: t.raw,
							tokens: [t]
						}) : e.tokens.unshift(t);
					}
				} else e.task &&= !1;
				if (!i.loose) {
					let t = e.tokens.filter((e) => e.type === "space");
					i.loose = t.length > 0 && t.some((e) => this.rules.other.anyLine.test(e.raw));
				}
			}
			if (i.loose) for (let e of i.items) {
				e.loose = !0;
				for (let t of e.tokens) t.type === "text" && (t.type = "paragraph");
			}
			return i;
		}
	}
	html(e) {
		let t = this.rules.block.html.exec(e);
		if (t) {
			let e = jn(t[0]);
			return {
				type: "html",
				block: !0,
				raw: e,
				pre: t[1] === "pre" || t[1] === "script" || t[1] === "style",
				text: e
			};
		}
	}
	def(e) {
		let t = this.rules.block.def.exec(e);
		if (t) {
			let e = t[1].toLowerCase().replace(this.rules.other.multipleSpaceGlobal, " "), n = t[2] ? t[2].replace(this.rules.other.hrefBrackets, "$1").replace(this.rules.inline.anyPunctuation, "$1") : "", r = t[3] ? t[3].substring(1, t[3].length - 1).replace(this.rules.inline.anyPunctuation, "$1") : t[3];
			return {
				type: "def",
				tag: e,
				raw: An(t[0], "\n"),
				href: n,
				title: r
			};
		}
	}
	table(e) {
		let t = this.rules.block.table.exec(e);
		if (!t || !this.rules.other.tableDelimiter.test(t[2])) return;
		let n = kn(t[1]), r = t[2].replace(this.rules.other.tableAlignChars, "").split("|"), i = t[3]?.trim() ? t[3].replace(this.rules.other.tableRowBlankLine, "").split("\n") : [], a = {
			type: "table",
			raw: An(t[0], "\n"),
			header: [],
			align: [],
			rows: []
		};
		if (n.length === r.length) {
			for (let e of r) this.rules.other.tableAlignRight.test(e) ? a.align.push("right") : this.rules.other.tableAlignCenter.test(e) ? a.align.push("center") : this.rules.other.tableAlignLeft.test(e) ? a.align.push("left") : a.align.push(null);
			for (let e = 0; e < n.length; e++) a.header.push({
				text: n[e],
				tokens: this.lexer.inline(n[e]),
				header: !0,
				align: a.align[e]
			});
			for (let e of i) a.rows.push(kn(e, a.header.length).map((e, t) => ({
				text: e,
				tokens: this.lexer.inline(e),
				header: !1,
				align: a.align[t]
			})));
			return a;
		}
	}
	lheading(e) {
		let t = this.rules.block.lheading.exec(e);
		if (t) {
			let e = t[1].trim();
			return {
				type: "heading",
				raw: An(t[0], "\n"),
				depth: t[2].charAt(0) === "=" ? 1 : 2,
				text: e,
				tokens: this.lexer.inline(e)
			};
		}
	}
	paragraph(e) {
		let t = this.rules.block.paragraph.exec(e);
		if (t) {
			let e = t[1].charAt(t[1].length - 1) === "\n" ? t[1].slice(0, -1) : t[1];
			return {
				type: "paragraph",
				raw: t[0],
				text: e,
				tokens: this.lexer.inline(e)
			};
		}
	}
	text(e) {
		let t = this.rules.block.text.exec(e);
		if (t) return {
			type: "text",
			raw: t[0],
			text: t[0],
			tokens: this.lexer.inline(t[0])
		};
	}
	escape(e) {
		let t = this.rules.inline.escape.exec(e);
		if (t) return {
			type: "escape",
			raw: t[0],
			text: t[1]
		};
	}
	tag(e) {
		let t = this.rules.inline.tag.exec(e);
		if (t) return !this.lexer.state.inLink && this.rules.other.startATag.test(t[0]) ? this.lexer.state.inLink = !0 : this.lexer.state.inLink && this.rules.other.endATag.test(t[0]) && (this.lexer.state.inLink = !1), !this.lexer.state.inRawBlock && this.rules.other.startPreScriptTag.test(t[0]) ? this.lexer.state.inRawBlock = !0 : this.lexer.state.inRawBlock && this.rules.other.endPreScriptTag.test(t[0]) && (this.lexer.state.inRawBlock = !1), {
			type: "html",
			raw: t[0],
			inLink: this.lexer.state.inLink,
			inRawBlock: this.lexer.state.inRawBlock,
			block: !1,
			text: t[0]
		};
	}
	link(e) {
		let t = this.rules.inline.link.exec(e);
		if (t) {
			let e = t[2].trim();
			if (!this.options.pedantic && this.rules.other.startAngleBracket.test(e)) {
				if (!this.rules.other.endAngleBracket.test(e)) return;
				let t = An(e.slice(0, -1), "\\");
				if ((e.length - t.length) % 2 == 0) return;
			} else {
				let e = Mn(t[2], "()");
				if (e === -2) return;
				if (e > -1) {
					let n = (t[0].indexOf("!") === 0 ? 5 : 4) + t[1].length + e;
					t[2] = t[2].substring(0, e), t[0] = t[0].substring(0, n).trim(), t[3] = "";
				}
			}
			let n = t[2], r = "";
			if (this.options.pedantic) {
				let e = this.rules.other.pedanticHrefTitle.exec(n);
				e && (n = e[1], r = e[3]);
			} else r = t[3] ? t[3].slice(1, -1) : "";
			return n = n.trim(), this.rules.other.startAngleBracket.test(n) && (n = this.options.pedantic && !this.rules.other.endAngleBracket.test(e) ? n.slice(1) : n.slice(1, -1)), Pn(t, {
				href: n && n.replace(this.rules.inline.anyPunctuation, "$1"),
				title: r && r.replace(this.rules.inline.anyPunctuation, "$1")
			}, t[0], this.lexer, this.rules);
		}
	}
	reflink(e, t) {
		let n;
		if ((n = this.rules.inline.reflink.exec(e)) || (n = this.rules.inline.nolink.exec(e))) {
			let e = t[(n[2] || n[1]).replace(this.rules.other.multipleSpaceGlobal, " ").toLowerCase()];
			if (!e) {
				let e = n[0].charAt(0);
				return {
					type: "text",
					raw: e,
					text: e
				};
			}
			return Pn(n, e, n[0], this.lexer, this.rules);
		}
	}
	emStrong(e, t, n = "") {
		let r = this.rules.inline.emStrongLDelim.exec(e);
		if (!(!r || !r[1] && !r[2] && !r[3] && !r[4] || r[4] && n.match(this.rules.other.unicodeAlphaNumeric)) && (!(r[1] || r[3]) || !n || this.rules.inline.punctuation.exec(n))) {
			let i = [...r[0]].length - 1, a, o, s = i, c = 0, l = r[0][0], u = n === l, d = l === "*" ? this.rules.inline.emStrongRDelimAst : this.rules.inline.emStrongRDelimUnd;
			for (d.lastIndex = 0, t = t.slice(-1 * e.length + i); (r = d.exec(t)) !== null;) {
				if (a = r[1] || r[2] || r[3] || r[4] || r[5] || r[6], !a) continue;
				if (o = [...a].length, r[3] || r[4]) {
					s += o;
					continue;
				}
				if (r[5] || r[6]) {
					if (i % 3 && !((i + o) % 3)) {
						c += o;
						continue;
					}
					if (u) break;
				}
				if (s -= o, s > 0) continue;
				o = Math.min(o, o + s + c);
				let t = [...r[0]][0].length, n = e.slice(0, i + r.index + t + o);
				if (Math.min(i, o) % 2) {
					let e = n.slice(1, -1);
					return {
						type: "em",
						raw: n,
						text: e,
						tokens: this.lexer.inlineTokens(e)
					};
				}
				let l = n.slice(2, -2);
				return {
					type: "strong",
					raw: n,
					text: l,
					tokens: this.lexer.inlineTokens(l)
				};
			}
		}
	}
	codespan(e) {
		let t = this.rules.inline.code.exec(e);
		if (t) {
			let e = t[2].replace(this.rules.other.newLineCharGlobal, " "), n = this.rules.other.nonSpaceChar.test(e), r = this.rules.other.startingSpaceChar.test(e) && this.rules.other.endingSpaceChar.test(e);
			return n && r && (e = e.substring(1, e.length - 1)), {
				type: "codespan",
				raw: t[0],
				text: e
			};
		}
	}
	br(e) {
		let t = this.rules.inline.br.exec(e);
		if (t) return {
			type: "br",
			raw: t[0]
		};
	}
	del(e, t, n = "") {
		let r = this.rules.inline.delLDelim.exec(e);
		if (r && (!r[1] || !n || this.rules.inline.punctuation.exec(n))) {
			let n = [...r[0]].length - 1, i, a, o = n, s = this.rules.inline.delRDelim;
			for (s.lastIndex = 0, t = t.slice(-1 * e.length + n); (r = s.exec(t)) !== null;) {
				if (i = r[1] || r[2] || r[3] || r[4] || r[5] || r[6], !i || (a = [...i].length, a !== n)) continue;
				if (r[3] || r[4]) {
					o += a;
					continue;
				}
				if (o -= a, o > 0) continue;
				a = Math.min(a, a + o);
				let t = [...r[0]][0].length, s = e.slice(0, n + r.index + t + a), c = s.slice(n, -n);
				return {
					type: "del",
					raw: s,
					text: c,
					tokens: this.lexer.inlineTokens(c)
				};
			}
		}
	}
	autolink(e) {
		let t = this.rules.inline.autolink.exec(e);
		if (t) {
			let e, n;
			return t[2] === "@" ? (e = t[1], n = "mailto:" + e) : (e = t[1], n = e), {
				type: "link",
				raw: t[0],
				text: e,
				href: n,
				tokens: [{
					type: "text",
					raw: e,
					text: e
				}]
			};
		}
	}
	url(e) {
		let t;
		if (t = this.rules.inline.url.exec(e)) {
			let e, n;
			if (t[2] === "@") e = t[0], n = "mailto:" + e;
			else {
				let r;
				do
					r = t[0], t[0] = this.rules.inline._backpedal.exec(t[0])?.[0] ?? "";
				while (r !== t[0]);
				e = t[0], n = t[1] === "www." ? "http://" + t[0] : t[0];
			}
			return {
				type: "link",
				raw: t[0],
				text: e,
				href: n,
				tokens: [{
					type: "text",
					raw: e,
					text: e
				}]
			};
		}
	}
	inlineText(e) {
		let t = this.rules.inline.text.exec(e);
		if (t) {
			let e = this.lexer.state.inRawBlock;
			return {
				type: "text",
				raw: t[0],
				text: t[0],
				escaped: e
			};
		}
	}
}, Z = class e {
	tokens;
	options;
	state;
	inlineQueue;
	tokenizer;
	constructor(e) {
		this.tokens = [], this.tokens.links = Object.create(null), this.options = e || B, this.options.tokenizer = this.options.tokenizer || new In(), this.tokenizer = this.options.tokenizer, this.tokenizer.options = this.options, this.tokenizer.lexer = this, this.inlineQueue = [], this.state = {
			inLink: !1,
			inRawBlock: !1,
			top: !0
		};
		let t = {
			other: U,
			block: wn.normal,
			inline: Tn.normal
		};
		this.options.pedantic ? (t.block = wn.pedantic, t.inline = Tn.pedantic) : this.options.gfm && (t.block = wn.gfm, t.inline = this.options.breaks ? Tn.breaks : Tn.gfm), this.tokenizer.rules = t;
	}
	static get rules() {
		return {
			block: wn,
			inline: Tn
		};
	}
	static lex(t, n) {
		return new e(n).lex(t);
	}
	static lexInline(t, n) {
		return new e(n).inlineTokens(t);
	}
	lex(e) {
		e = e.replace(U.carriageReturn, "\n"), this.blockTokens(e, this.tokens);
		for (let e = 0; e < this.inlineQueue.length; e++) {
			let t = this.inlineQueue[e];
			this.inlineTokens(t.src, t.tokens);
		}
		return this.inlineQueue = [], this.tokens;
	}
	blockTokens(e, t = [], n = !1) {
		this.tokenizer.lexer = this, this.options.pedantic && (e = e.replace(U.tabCharGlobal, "    ").replace(U.spaceLine, ""));
		let r = Infinity;
		for (; e;) {
			if (e.length < r) r = e.length;
			else {
				this.infiniteLoopError(e.charCodeAt(0));
				break;
			}
			let i;
			if (this.options.extensions?.block?.some((n) => (i = n.call({ lexer: this }, e, t)) ? (e = e.substring(i.raw.length), t.push(i), !0) : !1)) continue;
			if (i = this.tokenizer.space(e)) {
				e = e.substring(i.raw.length);
				let n = t.at(-1);
				i.raw.length === 1 && n !== void 0 ? n.raw += "\n" : t.push(i);
				continue;
			}
			if (i = this.tokenizer.code(e)) {
				e = e.substring(i.raw.length);
				let n = t.at(-1);
				n?.type === "paragraph" || n?.type === "text" ? (n.raw += (n.raw.endsWith("\n") ? "" : "\n") + i.raw, n.text += "\n" + i.text, this.inlineQueue.at(-1).src = n.text) : t.push(i);
				continue;
			}
			if (i = this.tokenizer.fences(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.heading(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.hr(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.blockquote(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.list(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.html(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.def(e)) {
				e = e.substring(i.raw.length);
				let n = t.at(-1);
				n?.type === "paragraph" || n?.type === "text" ? (n.raw += (n.raw.endsWith("\n") ? "" : "\n") + i.raw, n.text += "\n" + i.raw, this.inlineQueue.at(-1).src = n.text) : this.tokens.links[i.tag] || (this.tokens.links[i.tag] = {
					href: i.href,
					title: i.title
				}, t.push(i));
				continue;
			}
			if (i = this.tokenizer.table(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			if (i = this.tokenizer.lheading(e)) {
				e = e.substring(i.raw.length), t.push(i);
				continue;
			}
			let a = e;
			if (this.options.extensions?.startBlock) {
				let t = Infinity, n = e.slice(1), r;
				this.options.extensions.startBlock.forEach((e) => {
					r = e.call({ lexer: this }, n), typeof r == "number" && r >= 0 && (t = Math.min(t, r));
				}), t < Infinity && t >= 0 && (a = e.substring(0, t + 1));
			}
			if (this.state.top && (i = this.tokenizer.paragraph(a))) {
				let r = t.at(-1);
				n && r?.type === "paragraph" ? (r.raw += (r.raw.endsWith("\n") ? "" : "\n") + i.raw, r.text += "\n" + i.text, this.inlineQueue.pop(), this.inlineQueue.at(-1).src = r.text) : t.push(i), n = a.length !== e.length, e = e.substring(i.raw.length);
				continue;
			}
			if (i = this.tokenizer.text(e)) {
				e = e.substring(i.raw.length);
				let n = t.at(-1);
				n?.type === "text" ? (n.raw += (n.raw.endsWith("\n") ? "" : "\n") + i.raw, n.text += "\n" + i.text, this.inlineQueue.pop(), this.inlineQueue.at(-1).src = n.text) : t.push(i);
				continue;
			}
			if (e) {
				this.infiniteLoopError(e.charCodeAt(0));
				break;
			}
		}
		return this.state.top = !0, t;
	}
	inline(e, t = []) {
		return this.inlineQueue.push({
			src: e,
			tokens: t
		}), t;
	}
	inlineTokens(e, t = []) {
		this.tokenizer.lexer = this;
		let n = e;
		if (this.tokens.links) {
			let e = Object.keys(this.tokens.links);
			e.length > 0 && (n = n.replace(this.tokenizer.rules.inline.reflinkSearch, (t) => e.includes(t.slice(t.lastIndexOf("[") + 1, -1)) ? "[" + "a".repeat(t.length - 2) + "]" : t));
		}
		n = n.replace(this.tokenizer.rules.inline.anyPunctuation, "++"), n = n.replace(this.tokenizer.rules.inline.blockSkip, (e, t, n) => {
			let r = n ? n.length : 0;
			return e.slice(0, r) + "[" + "a".repeat(e.length - r - 2) + "]";
		}), n = this.options.hooks?.emStrongMask?.call({ lexer: this }, n) ?? n;
		let r = !1, i = "", a = Infinity;
		for (; e;) {
			if (e.length < a) a = e.length;
			else {
				this.infiniteLoopError(e.charCodeAt(0));
				break;
			}
			r || (i = ""), r = !1;
			let o;
			if (this.options.extensions?.inline?.some((n) => (o = n.call({ lexer: this }, e, t)) ? (e = e.substring(o.raw.length), t.push(o), !0) : !1)) continue;
			if (o = this.tokenizer.escape(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.tag(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.link(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.reflink(e, this.tokens.links)) {
				e = e.substring(o.raw.length);
				let n = t.at(-1);
				o.type === "text" && n?.type === "text" ? (n.raw += o.raw, n.text += o.text) : t.push(o);
				continue;
			}
			if (o = this.tokenizer.emStrong(e, n, i)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.codespan(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.br(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.del(e, n, i)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (o = this.tokenizer.autolink(e)) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			if (!this.state.inLink && (o = this.tokenizer.url(e))) {
				e = e.substring(o.raw.length), t.push(o);
				continue;
			}
			let s = e;
			if (this.options.extensions?.startInline) {
				let t = Infinity, n = e.slice(1), r;
				this.options.extensions.startInline.forEach((e) => {
					r = e.call({ lexer: this }, n), typeof r == "number" && r >= 0 && (t = Math.min(t, r));
				}), t < Infinity && t >= 0 && (s = e.substring(0, t + 1));
			}
			if (o = this.tokenizer.inlineText(s)) {
				e = e.substring(o.raw.length), o.raw.slice(-1) !== "_" && (i = o.raw.slice(-1)), r = !0;
				let n = t.at(-1);
				n?.type === "text" ? (n.raw += o.raw, n.text += o.text) : t.push(o);
				continue;
			}
			if (e) {
				this.infiniteLoopError(e.charCodeAt(0));
				break;
			}
		}
		return t;
	}
	infiniteLoopError(e) {
		let t = "Infinite loop on byte: " + e;
		if (this.options.silent) console.error(t);
		else throw Error(t);
	}
}, Ln = class {
	options;
	parser;
	constructor(e) {
		this.options = e || B;
	}
	space(e) {
		return "";
	}
	code({ text: e, lang: t, escaped: n }) {
		let r = (t || "").match(U.notSpaceStart)?.[0], i = e.replace(U.endingNewline, "") + "\n";
		return r ? "<pre><code class=\"language-" + X(r) + "\">" + (n ? i : X(i, !0)) + "</code></pre>\n" : "<pre><code>" + (n ? i : X(i, !0)) + "</code></pre>\n";
	}
	blockquote({ tokens: e }) {
		return `<blockquote>
${this.parser.parse(e)}</blockquote>
`;
	}
	html({ text: e }) {
		return e;
	}
	def(e) {
		return "";
	}
	heading({ tokens: e, depth: t }) {
		return `<h${t}>${this.parser.parseInline(e)}</h${t}>
`;
	}
	hr(e) {
		return "<hr>\n";
	}
	list(e) {
		let t = e.ordered, n = e.start, r = "";
		for (let t = 0; t < e.items.length; t++) {
			let n = e.items[t];
			r += this.listitem(n);
		}
		let i = t ? "ol" : "ul", a = t && n !== 1 ? " start=\"" + n + "\"" : "";
		return "<" + i + a + ">\n" + r + "</" + i + ">\n";
	}
	listitem(e) {
		return `<li>${this.parser.parse(e.tokens)}</li>
`;
	}
	checkbox({ checked: e }) {
		return "<input " + (e ? "checked=\"\" " : "") + "disabled=\"\" type=\"checkbox\"> ";
	}
	paragraph({ tokens: e }) {
		return `<p>${this.parser.parseInline(e)}</p>
`;
	}
	table(e) {
		let t = "", n = "";
		for (let t = 0; t < e.header.length; t++) n += this.tablecell(e.header[t]);
		t += this.tablerow({ text: n });
		let r = "";
		for (let t = 0; t < e.rows.length; t++) {
			let i = e.rows[t];
			n = "";
			for (let e = 0; e < i.length; e++) n += this.tablecell(i[e]);
			r += this.tablerow({ text: n });
		}
		return r &&= `<tbody>${r}</tbody>`, "<table>\n<thead>\n" + t + "</thead>\n" + r + "</table>\n";
	}
	tablerow({ text: e }) {
		return `<tr>
${e}</tr>
`;
	}
	tablecell(e) {
		let t = this.parser.parseInline(e.tokens), n = e.header ? "th" : "td";
		return (e.align ? `<${n} align="${e.align}">` : `<${n}>`) + t + `</${n}>
`;
	}
	strong({ tokens: e }) {
		return `<strong>${this.parser.parseInline(e)}</strong>`;
	}
	em({ tokens: e }) {
		return `<em>${this.parser.parseInline(e)}</em>`;
	}
	codespan({ text: e }) {
		return `<code>${X(e, !0)}</code>`;
	}
	br(e) {
		return "<br>";
	}
	del({ tokens: e }) {
		return `<del>${this.parser.parseInline(e)}</del>`;
	}
	link({ href: e, title: t, tokens: n }) {
		let r = this.parser.parseInline(n), i = On(e);
		if (i === null) return r;
		e = i;
		let a = "<a href=\"" + e + "\"";
		return t && (a += " title=\"" + X(t) + "\""), a += ">" + r + "</a>", a;
	}
	image({ href: e, title: t, text: n, tokens: r }) {
		r && (n = this.parser.parseInline(r, this.parser.textRenderer));
		let i = On(e);
		if (i === null) return X(n);
		e = i;
		let a = `<img src="${e}" alt="${X(n)}"`;
		return t && (a += ` title="${X(t)}"`), a += ">", a;
	}
	text(e) {
		return "tokens" in e && e.tokens ? this.parser.parseInline(e.tokens) : "escaped" in e && e.escaped ? e.text : X(e.text);
	}
}, Rn = class {
	strong({ text: e }) {
		return e;
	}
	em({ text: e }) {
		return e;
	}
	codespan({ text: e }) {
		return e;
	}
	del({ text: e }) {
		return e;
	}
	html({ text: e }) {
		return e;
	}
	text({ text: e }) {
		return e;
	}
	link({ text: e }) {
		return "" + e;
	}
	image({ text: e }) {
		return "" + e;
	}
	br() {
		return "";
	}
	checkbox({ raw: e }) {
		return e;
	}
}, Q = class e {
	options;
	renderer;
	textRenderer;
	constructor(e) {
		this.options = e || B, this.options.renderer = this.options.renderer || new Ln(), this.renderer = this.options.renderer, this.renderer.options = this.options, this.renderer.parser = this, this.textRenderer = new Rn();
	}
	static parse(t, n) {
		return new e(n).parse(t);
	}
	static parseInline(t, n) {
		return new e(n).parseInline(t);
	}
	parse(e) {
		this.renderer.parser = this;
		let t = "";
		for (let n = 0; n < e.length; n++) {
			let r = e[n];
			if (this.options.extensions?.renderers?.[r.type]) {
				let e = r, n = this.options.extensions.renderers[e.type].call({ parser: this }, e);
				if (n !== !1 || ![
					"space",
					"hr",
					"heading",
					"code",
					"table",
					"blockquote",
					"list",
					"checkbox",
					"html",
					"def",
					"paragraph",
					"text"
				].includes(e.type)) {
					t += n || "";
					continue;
				}
			}
			let i = r;
			switch (i.type) {
				case "space":
					t += this.renderer.space(i);
					break;
				case "hr":
					t += this.renderer.hr(i);
					break;
				case "heading":
					t += this.renderer.heading(i);
					break;
				case "code":
					t += this.renderer.code(i);
					break;
				case "table":
					t += this.renderer.table(i);
					break;
				case "blockquote":
					t += this.renderer.blockquote(i);
					break;
				case "list":
					t += this.renderer.list(i);
					break;
				case "checkbox":
					t += this.renderer.checkbox(i);
					break;
				case "html":
					t += this.renderer.html(i);
					break;
				case "def":
					t += this.renderer.def(i);
					break;
				case "paragraph":
					t += this.renderer.paragraph(i);
					break;
				case "text":
					t += this.renderer.text(i);
					break;
				default: {
					let e = "Token with \"" + i.type + "\" type was not found.";
					if (this.options.silent) return console.error(e), "";
					throw Error(e);
				}
			}
		}
		return t;
	}
	parseInline(e, t = this.renderer) {
		this.renderer.parser = this;
		let n = "";
		for (let r = 0; r < e.length; r++) {
			let i = e[r];
			if (this.options.extensions?.renderers?.[i.type]) {
				let e = this.options.extensions.renderers[i.type].call({ parser: this }, i);
				if (e !== !1 || ![
					"escape",
					"html",
					"link",
					"image",
					"checkbox",
					"strong",
					"em",
					"codespan",
					"br",
					"del",
					"text"
				].includes(i.type)) {
					n += e || "";
					continue;
				}
			}
			let a = i;
			switch (a.type) {
				case "escape":
					n += t.text(a);
					break;
				case "html":
					n += t.html(a);
					break;
				case "link":
					n += t.link(a);
					break;
				case "image":
					n += t.image(a);
					break;
				case "checkbox":
					n += t.checkbox(a);
					break;
				case "strong":
					n += t.strong(a);
					break;
				case "em":
					n += t.em(a);
					break;
				case "codespan":
					n += t.codespan(a);
					break;
				case "br":
					n += t.br(a);
					break;
				case "del":
					n += t.del(a);
					break;
				case "text":
					n += t.text(a);
					break;
				default: {
					let e = "Token with \"" + a.type + "\" type was not found.";
					if (this.options.silent) return console.error(e), "";
					throw Error(e);
				}
			}
		}
		return n;
	}
}, zn = class {
	options;
	block;
	constructor(e) {
		this.options = e || B;
	}
	static passThroughHooks = /* @__PURE__ */ new Set([
		"preprocess",
		"postprocess",
		"processAllTokens",
		"emStrongMask"
	]);
	static passThroughHooksRespectAsync = /* @__PURE__ */ new Set([
		"preprocess",
		"postprocess",
		"processAllTokens"
	]);
	preprocess(e) {
		return e;
	}
	postprocess(e) {
		return e;
	}
	processAllTokens(e) {
		return e;
	}
	emStrongMask(e) {
		return e;
	}
	provideLexer(e = this.block) {
		return e ? Z.lex : Z.lexInline;
	}
	provideParser(e = this.block) {
		return e ? Q.parse : Q.parseInline;
	}
}, Bn = new class {
	defaults = gt();
	options = this.setOptions;
	parse = this.parseMarkdown(!0);
	parseInline = this.parseMarkdown(!1);
	Parser = Q;
	Renderer = Ln;
	TextRenderer = Rn;
	Lexer = Z;
	Tokenizer = In;
	Hooks = zn;
	constructor(...e) {
		this.use(...e);
	}
	walkTokens(e, t) {
		let n = [];
		for (let r of e) switch (n = n.concat(t.call(this, r)), r.type) {
			case "table": {
				let e = r;
				for (let r of e.header) n = n.concat(this.walkTokens(r.tokens, t));
				for (let r of e.rows) for (let e of r) n = n.concat(this.walkTokens(e.tokens, t));
				break;
			}
			case "list": {
				let e = r;
				n = n.concat(this.walkTokens(e.items, t));
				break;
			}
			default: {
				let e = r;
				this.defaults.extensions?.childTokens?.[e.type] ? this.defaults.extensions.childTokens[e.type].forEach((r) => {
					let i = e[r].flat(Infinity);
					n = n.concat(this.walkTokens(i, t));
				}) : e.tokens && (n = n.concat(this.walkTokens(e.tokens, t)));
			}
		}
		return n;
	}
	use(...e) {
		let t = this.defaults.extensions || {
			renderers: {},
			childTokens: {}
		};
		return e.forEach((e) => {
			let n = { ...e };
			if (n.async = this.defaults.async || n.async || !1, e.extensions && (e.extensions.forEach((e) => {
				if (!e.name) throw Error("extension name required");
				if ("renderer" in e) {
					let n = t.renderers[e.name];
					n ? t.renderers[e.name] = function(...t) {
						let r = e.renderer.apply(this, t);
						return r === !1 && (r = n.apply(this, t)), r;
					} : t.renderers[e.name] = e.renderer;
				}
				if ("tokenizer" in e) {
					if (!e.level || e.level !== "block" && e.level !== "inline") throw Error("extension level must be 'block' or 'inline'");
					let n = t[e.level];
					n ? n.unshift(e.tokenizer) : t[e.level] = [e.tokenizer], e.start && (e.level === "block" ? t.startBlock ? t.startBlock.push(e.start) : t.startBlock = [e.start] : e.level === "inline" && (t.startInline ? t.startInline.push(e.start) : t.startInline = [e.start]));
				}
				"childTokens" in e && e.childTokens && (t.childTokens[e.name] = e.childTokens);
			}), n.extensions = t), e.renderer) {
				let t = this.defaults.renderer || new Ln(this.defaults);
				for (let n in e.renderer) {
					if (!(n in t)) throw Error(`renderer '${n}' does not exist`);
					if (["options", "parser"].includes(n)) continue;
					let r = n, i = e.renderer[r], a = t[r];
					t[r] = (...e) => {
						let n = i.apply(t, e);
						return n === !1 && (n = a.apply(t, e)), n || "";
					};
				}
				n.renderer = t;
			}
			if (e.tokenizer) {
				let t = this.defaults.tokenizer || new In(this.defaults);
				for (let n in e.tokenizer) {
					if (!(n in t)) throw Error(`tokenizer '${n}' does not exist`);
					if ([
						"options",
						"rules",
						"lexer"
					].includes(n)) continue;
					let r = n, i = e.tokenizer[r], a = t[r];
					t[r] = (...e) => {
						let n = i.apply(t, e);
						return n === !1 && (n = a.apply(t, e)), n;
					};
				}
				n.tokenizer = t;
			}
			if (e.hooks) {
				let t = this.defaults.hooks || new zn();
				for (let n in e.hooks) {
					if (!(n in t)) throw Error(`hook '${n}' does not exist`);
					if (["options", "block"].includes(n)) continue;
					let r = n, i = e.hooks[r], a = t[r];
					t[r] = zn.passThroughHooks.has(n) ? (e) => {
						if (this.defaults.async && zn.passThroughHooksRespectAsync.has(n)) return (async () => {
							let n = await i.call(t, e);
							return a.call(t, n);
						})();
						let r = i.call(t, e);
						return a.call(t, r);
					} : (...e) => {
						if (this.defaults.async) return (async () => {
							let n = await i.apply(t, e);
							return n === !1 && (n = await a.apply(t, e)), n;
						})();
						let n = i.apply(t, e);
						return n === !1 && (n = a.apply(t, e)), n;
					};
				}
				n.hooks = t;
			}
			if (e.walkTokens) {
				let t = this.defaults.walkTokens, r = e.walkTokens;
				n.walkTokens = function(e) {
					let n = [];
					return n.push(r.call(this, e)), t && (n = n.concat(t.call(this, e))), n;
				};
			}
			this.defaults = {
				...this.defaults,
				...n
			};
		}), this;
	}
	setOptions(e) {
		return this.defaults = {
			...this.defaults,
			...e
		}, this;
	}
	lexer(e, t) {
		return Z.lex(e, t ?? this.defaults);
	}
	parser(e, t) {
		return Q.parse(e, t ?? this.defaults);
	}
	parseMarkdown(e) {
		return (t, n) => {
			let r = { ...n }, i = {
				...this.defaults,
				...r
			}, a = this.onError(!!i.silent, !!i.async);
			if (this.defaults.async === !0 && r.async === !1) return a(/* @__PURE__ */ Error("marked(): The async option was set to true by an extension. Remove async: false from the parse options object to return a Promise."));
			if (typeof t > "u" || t === null) return a(/* @__PURE__ */ Error("marked(): input parameter is undefined or null"));
			if (typeof t != "string") return a(/* @__PURE__ */ Error("marked(): input parameter is of type " + Object.prototype.toString.call(t) + ", string expected"));
			if (i.hooks && (i.hooks.options = i, i.hooks.block = e), i.async) return (async () => {
				let n = i.hooks ? await i.hooks.preprocess(t) : t, r = await (i.hooks ? await i.hooks.provideLexer(e) : e ? Z.lex : Z.lexInline)(n, i), a = i.hooks ? await i.hooks.processAllTokens(r) : r;
				i.walkTokens && await Promise.all(this.walkTokens(a, i.walkTokens));
				let o = await (i.hooks ? await i.hooks.provideParser(e) : e ? Q.parse : Q.parseInline)(a, i);
				return i.hooks ? await i.hooks.postprocess(o) : o;
			})().catch(a);
			try {
				i.hooks && (t = i.hooks.preprocess(t));
				let n = (i.hooks ? i.hooks.provideLexer(e) : e ? Z.lex : Z.lexInline)(t, i);
				i.hooks && (n = i.hooks.processAllTokens(n)), i.walkTokens && this.walkTokens(n, i.walkTokens);
				let r = (i.hooks ? i.hooks.provideParser(e) : e ? Q.parse : Q.parseInline)(n, i);
				return i.hooks && (r = i.hooks.postprocess(r)), r;
			} catch (e) {
				return a(e);
			}
		};
	}
	onError(e, t) {
		return (n) => {
			if (n.message += "\nPlease report this to https://github.com/markedjs/marked.", e) {
				let e = "<p>An error occurred:</p><pre>" + X(n.message + "", !0) + "</pre>";
				return t ? Promise.resolve(e) : e;
			}
			if (t) return Promise.reject(n);
			throw n;
		};
	}
}();
function $(e, t) {
	return Bn.parse(e, t);
}
$.options = $.setOptions = function(e) {
	return Bn.setOptions(e), $.defaults = Bn.defaults, _t($.defaults), $;
}, $.getDefaults = gt, $.defaults = B;
function Vn(...e) {
	return Bn.use(...e), $.defaults = Bn.defaults, _t($.defaults), $;
}
$.use = Vn, $.walkTokens = function(e, t) {
	return Bn.walkTokens(e, t);
}, $.parseInline = Bn.parseInline, $.Parser = Q, $.parser = Q.parse, $.Renderer = Ln, $.TextRenderer = Rn, $.Lexer = Z, $.lexer = Z.lex, $.Tokenizer = In, $.Hooks = zn, $.parse = $, $.options, $.setOptions, $.walkTokens, $.parseInline, Q.parse, Z.lex;
//#endregion
//#region resources/js/composables/useAiChat.ts
function Hn(e, t) {
	let r = _(null), i = _([]), a = _([]), o = _(!1), s = _(!1), c = _(!1), l = _(null), u = _("Thinking…"), d = _(null), f = n(() => r.value !== null), p = null;
	function m() {
		p?.abort(), p = null, l.value = null, c.value = !1, u.value = "Thinking…";
	}
	function h() {
		m(), r.value = null, i.value = [], a.value = [], o.value = !1, s.value = !1, d.value = null;
	}
	function g() {
		m(), r.value = null, i.value = [], d.value = null;
	}
	async function v() {
		o.value = !0;
		try {
			let { data: t } = await e.get(E.conversations);
			a.value = t.conversations;
		} catch {} finally {
			o.value = !1;
		}
	}
	async function y(n) {
		m(), s.value = !0, d.value = null;
		try {
			let { data: t } = await e.get(E.conversation(n));
			r.value = t.conversation.id, i.value = t.messages;
		} catch (e) {
			let n = Jn(e, "Unable to load this conversation.");
			d.value = n, t("error", n);
		} finally {
			s.value = !1;
		}
	}
	async function b(t) {
		let n = t.trim();
		if (!n || c.value) return;
		d.value = null, c.value = !0, l.value = null, u.value = "Thinking…";
		let a = {
			id: -Date.now(),
			role: "user",
			content: n,
			created_at: (/* @__PURE__ */ new Date()).toISOString()
		};
		i.value.push(a);
		let o = new AbortController();
		p = o;
		let s = !1, f = (e) => {
			if (!e) return;
			if (l.value === null) {
				let t = -Date.now() - 1;
				l.value = t, i.value.push({
					id: t,
					role: "assistant",
					content: e,
					created_at: (/* @__PURE__ */ new Date()).toISOString()
				});
				return;
			}
			let t = i.value.find((e) => e.id === l.value);
			t && (t.content = `${t.content ?? ""}${e}`);
		}, m = (e, t) => {
			if (r.value = e.id, l.value !== null) {
				let e = i.value.findIndex((e) => e.id === l.value);
				e === -1 ? i.value.push(t) : i.value.splice(e, 1, t);
			} else i.value.push(t);
			l.value = null, v();
		};
		try {
			await qn(e, {
				conversation_id: r.value,
				message: n
			}, o.signal, (e, t) => {
				if (e === "conversation" && Un(t)) {
					s = !0, r.value = t.conversation.id;
					return;
				}
				if (e === "status" && typeof t?.message == "string") {
					u.value = t.message;
					return;
				}
				if (e === "delta" && typeof t?.content == "string") {
					f(t.content);
					return;
				}
				if (e === "done" && Wn(t)) {
					m(t.conversation, t.message);
					return;
				}
				if (e === "error") {
					let e = typeof t?.message == "string" ? t.message : "The assistant could not respond. Please try again.";
					throw Error(e);
				}
			});
		} catch (e) {
			if (e instanceof DOMException && e.name === "AbortError") {
				l.value = null;
				return;
			}
			!s && l.value === null && (i.value = i.value.filter((e) => e.id !== a.id)), l.value !== null && (i.value.find((e) => e.id === l.value)?.content || (i.value = i.value.filter((e) => e.id !== l.value))), l.value = null, d.value = Jn(e, "The assistant could not respond. Please try again.");
		} finally {
			p === o && (p = null), l.value = null, c.value = !1, u.value = "Thinking…";
		}
	}
	async function x(n, r) {
		let i = r.trim();
		if (i) try {
			await e.patch(E.conversation(n), { title: i });
			let t = a.value.find((e) => e.id === n);
			t && (t.title = i);
		} catch (e) {
			t("error", Jn(e, "Unable to rename this conversation."));
		}
	}
	async function S(n) {
		try {
			await e.delete(E.conversation(n)), a.value = a.value.filter((e) => e.id !== n), r.value === n && g();
		} catch (e) {
			t("error", Jn(e, "Unable to delete this conversation."));
		}
	}
	return {
		currentConversationId: r,
		messages: i,
		conversations: a,
		isLoadingConversations: o,
		isLoadingConversation: s,
		isSending: c,
		streamingMessageId: l,
		statusMessage: u,
		lastError: d,
		hasActiveConversation: f,
		stopStreaming: m,
		reset: h,
		newConversation: g,
		refreshConversations: v,
		loadConversation: y,
		sendMessage: b,
		renameConversation: x,
		deleteConversation: S
	};
}
function Un(e) {
	return !!(e && typeof e.conversation == "object" && e.conversation !== null && typeof e.conversation.id == "number");
}
function Wn(e) {
	return Un(e) && typeof e?.message == "object" && e.message !== null;
}
function Gn(e) {
	let t = `${e}=`, n = document.cookie.split("; ").find((e) => e.startsWith(t));
	return n ? decodeURIComponent(n.slice(t.length)) : null;
}
function Kn(e) {
	let t = {
		Accept: "text/event-stream",
		"Content-Type": "application/json",
		"X-Requested-With": "XMLHttpRequest"
	}, n = localStorage.getItem("selectedCompany") ?? e.defaults.headers.common?.company, r = localStorage.getItem("auth.token") ?? e.defaults.headers.common?.Authorization, i = localStorage.getItem("isAdminMode") === "true", a = Gn("XSRF-TOKEN");
	return typeof r == "string" && r && (t.Authorization = r), typeof n == "string" && n && !i && (t.company = n), a && (t["X-XSRF-TOKEN"] = a), t;
}
async function qn(e, t, n, r) {
	let i = (e.defaults.baseURL ?? "").replace(/\/$/, ""), a = localStorage.getItem("auth.token"), o = await fetch(`${i}${E.chatStream}`, {
		method: "POST",
		credentials: a ? "omit" : "same-origin",
		headers: Kn(e),
		body: JSON.stringify(t),
		signal: n
	}), s = o.headers.get("content-type") ?? "";
	if (!o.ok || s.includes("application/json")) {
		let e = await o.json().catch(() => null);
		if (!o.ok) {
			let t = typeof e?.message == "string" ? e.message : `Request failed (${o.status})`;
			throw Error(t);
		}
		Wn(e) && r("done", e);
		return;
	}
	let c = o.body?.getReader();
	if (!c) throw Error("Streaming response body is unavailable.");
	let l = new TextDecoder(), u = "", d = (e) => {
		let t = e.split(/\r?\n/), n = "message", i = [];
		for (let e of t) e.startsWith("event:") ? n = e.slice(6).trim() : e.startsWith("data:") && i.push(e.slice(5).trimStart());
		if (!i.length) return;
		let a = i.join("\n");
		try {
			r(n, JSON.parse(a));
		} catch (e) {
			if (n === "error") throw e;
		}
	};
	for (;;) {
		let { done: e, value: t } = await c.read();
		if (e) break;
		u += l.decode(t, { stream: !0 });
		let n = u.search(/\r?\n\r?\n/);
		for (; n !== -1;) {
			let e = u.slice(0, n), t = u.slice(n).match(/^\r?\n\r?\n/), r = t ? t[0].length : 2;
			u = u.slice(n + r), e.trim() && d(e), n = u.search(/\r?\n\r?\n/);
		}
	}
	u += l.decode(), u.trim() && d(u);
}
function Jn(e, t) {
	if (typeof e == "object" && e && "response" in e) {
		let t = e.response;
		if (typeof t?.data?.message == "string") return t.data.message;
	}
	return e instanceof Error && e.message ? e.message : t;
}
//#endregion
//#region resources/js/components/AiChatOverlay.vue?vue&type=script&setup=true&lang.ts
var Yn = {
	key: 1,
	class: "fixed inset-y-0 right-0 z-50 flex w-full bg-surface shadow-2xl sm:w-[480px] lg:w-[640px]",
	"aria-label": "AI Assistant"
}, Xn = { class: "hidden w-52 shrink-0 border-r border-line-default bg-surface-secondary sm:flex sm:flex-col" }, Zn = { class: "flex-1 overflow-y-auto p-2" }, Qn = {
	key: 0,
	class: "p-2 text-xs text-muted"
}, $n = {
	key: 1,
	class: "p-2 text-xs text-muted"
}, er = {
	key: 2,
	class: "space-y-1"
}, tr = ["onClick"], nr = { class: "hidden shrink-0 group-hover:flex" }, rr = ["onClick"], ir = ["onClick"], ar = { class: "flex min-w-0 flex-1 flex-col" }, or = { class: "flex h-14 items-center justify-between border-b border-line-default px-3" }, sr = { class: "flex items-center gap-2" }, cr = { class: "flex items-center gap-1" }, lr = {
	key: 0,
	class: "border-b border-line-default bg-surface-secondary p-2 sm:hidden"
}, ur = { class: "max-h-48 overflow-y-auto" }, dr = ["onClick"], fr = {
	key: 0,
	class: "p-2 text-xs text-muted"
}, pr = {
	key: 0,
	class: "py-12 text-center text-sm text-muted"
}, mr = {
	key: 1,
	class: "mx-auto mt-16 max-w-xs text-center text-sm text-muted"
}, hr = {
	key: 0,
	class: "max-w-[85%] whitespace-pre-wrap break-words rounded-lg bg-primary-500 px-4 py-2 text-sm text-white"
}, gr = {
	key: 1,
	class: "max-w-[85%] break-words rounded-lg bg-surface-tertiary px-4 py-2 text-sm text-body"
}, _r = ["innerHTML"], vr = {
	key: 0,
	class: "mt-1 inline-block h-3.5 w-1.5 animate-pulse rounded-sm bg-primary-500 align-middle",
	"aria-hidden": "true"
}, yr = {
	key: 2,
	class: "inline-flex items-center gap-2 rounded-lg bg-surface-tertiary px-4 py-2 text-sm italic text-muted"
}, br = {
	key: 3,
	class: "rounded bg-alert-error-bg p-3 text-xs text-alert-error-text"
}, xr = ["disabled"], Sr = ["disabled"], Cr = /* @__PURE__ */ l({
	__name: "AiChatOverlay",
	props: /*@__PURE__*/ d({
		client: { type: [Function, Object] },
		enabled: { type: Boolean },
		notify: { type: Function }
	}, {
		open: {
			type: Boolean,
			default: !1
		},
		openModifiers: {}
	}),
	emits: ["update:open"],
	setup(n) {
		let s = n, l = S(n, "open"), u = Hn(s.client, s.notify), d = _(""), m = _(null), g = _(!1), C = _(null), ee = _("");
		ne(l, (e) => {
			e && s.enabled && u.refreshConversations();
		}), ne(() => s.enabled, (e) => {
			e || (l.value = !1, u.reset());
		}), ne(() => [
			u.messages.value.length,
			u.messages.value[u.messages.value.length - 1]?.content?.length ?? 0,
			u.statusMessage.value
		], async ([e], [t]) => {
			if (await f(), !m.value) return;
			let n = m.value.scrollHeight - m.value.scrollTop - m.value.clientHeight;
			(e !== t || n < 180) && (m.value.scrollTop = m.value.scrollHeight);
		});
		function te() {
			l.value = !1, g.value = !1;
		}
		async function T(e) {
			await u.loadConversation(e.id), g.value = !1;
		}
		async function E() {
			let e = d.value;
			d.value = "", await u.sendMessage(e);
		}
		function oe(e, t) {
			t.stopPropagation(), C.value = e.id, ee.value = e.title ?? "";
		}
		async function se() {
			C.value !== null && await u.renameConversation(C.value, ee.value), C.value = null, ee.value = "";
		}
		async function ce(e, t) {
			t.stopPropagation(), window.confirm(`Delete “${e.title ?? "Untitled conversation"}”?`) && await u.deleteConversation(e.id);
		}
		function D() {
			u.newConversation(), g.value = !1;
		}
		function O(e) {
			e.key === "Enter" && !e.shiftKey && (e.preventDefault(), E());
		}
		function le(e) {
			return ht.sanitize($.parse(e ?? "", { async: !1 }));
		}
		return (s, f) => {
			let _ = y("BaseIcon");
			return h(), r(t, { to: "body" }, [l.value ? (h(), a("button", {
				key: 0,
				type: "button",
				class: "fixed inset-0 z-40 cursor-default bg-black/20",
				"aria-label": "Close AI Assistant",
				onClick: te
			})) : i("", !0), l.value ? (h(), a("aside", Yn, [o("section", Xn, [o("div", { class: "border-b border-line-default p-3" }, [o("button", {
				type: "button",
				class: "w-full rounded-md bg-btn-primary px-3 py-2 text-xs font-medium text-white hover:bg-btn-primary-hover",
				onClick: D
			}, " + New conversation ")]), o("div", Zn, [x(u).isLoadingConversations.value && !x(u).conversations.value.length ? (h(), a("p", Qn, "Loading history…")) : x(u).conversations.value.length ? (h(), a("ul", er, [(h(!0), a(e, null, v(x(u).conversations.value, (e) => (h(), a("li", { key: e.id }, [C.value === e.id ? (h(), a("form", {
				key: 0,
				class: "flex gap-1 p-1",
				onSubmit: ae(se, ["prevent"])
			}, [re(o("input", {
				"onUpdate:modelValue": f[0] ||= (e) => ee.value = e,
				class: "min-w-0 flex-1 rounded border border-line-default bg-surface px-2 py-1 text-xs text-body",
				"aria-label": "Conversation title",
				autofocus: "",
				onKeydown: f[1] ||= ie((e) => C.value = null, ["esc"])
			}, null, 544), [[w, ee.value]]), f[5] ||= o("button", {
				type: "submit",
				class: "rounded px-1 text-xs text-primary-500 hover:bg-hover",
				"aria-label": "Save conversation title"
			}, "Save", -1)], 32)) : (h(), a("div", {
				key: 1,
				class: p(["group flex items-center gap-1 rounded text-sm hover:bg-hover", x(u).currentConversationId.value === e.id ? "bg-hover-strong font-semibold text-heading" : "text-body"])
			}, [o("button", {
				type: "button",
				class: "min-w-0 flex-1 truncate px-2 py-2 text-left",
				onClick: (t) => T(e)
			}, b(e.title || "Untitled conversation"), 9, tr), o("span", nr, [o("button", {
				type: "button",
				class: "px-1 text-muted hover:text-heading",
				"aria-label": "Rename conversation",
				onClick: (t) => oe(e, t)
			}, "✎", 8, rr), o("button", {
				type: "button",
				class: "px-1 text-muted hover:text-alert-error-text",
				"aria-label": "Delete conversation",
				onClick: (t) => ce(e, t)
			}, "×", 8, ir)])], 2))]))), 128))])) : (h(), a("p", $n, "No conversations yet."))])]), o("section", ar, [
				o("header", or, [o("div", sr, [
					o("button", {
						type: "button",
						class: "rounded p-1 text-muted hover:bg-hover hover:text-heading sm:hidden",
						"aria-label": "Conversation history",
						onClick: f[2] ||= (e) => g.value = !g.value
					}, [c(_, {
						name: "Bars3Icon",
						class: "h-5 w-5"
					})]),
					c(_, {
						name: "SparklesIcon",
						class: "h-5 w-5 text-primary-500"
					}),
					f[6] ||= o("h2", { class: "text-sm font-semibold text-heading" }, "AI Assistant", -1)
				]), o("div", cr, [o("button", {
					type: "button",
					class: "rounded p-2 text-muted hover:bg-hover hover:text-heading",
					"aria-label": "New conversation",
					title: "New conversation",
					onClick: D
				}, [c(_, {
					name: "PlusIcon",
					class: "h-4 w-4"
				})]), o("button", {
					type: "button",
					class: "rounded p-2 text-muted hover:bg-hover hover:text-heading",
					"aria-label": "Close AI Assistant",
					onClick: te
				}, [c(_, {
					name: "XMarkIcon",
					class: "h-5 w-5"
				})])])]),
				g.value ? (h(), a("div", lr, [o("button", {
					type: "button",
					class: "mb-2 w-full rounded-md bg-btn-primary px-3 py-2 text-xs font-medium text-white",
					onClick: D
				}, "+ New conversation"), o("div", ur, [(h(!0), a(e, null, v(x(u).conversations.value, (e) => (h(), a("button", {
					key: e.id,
					type: "button",
					class: "block w-full truncate rounded px-2 py-2 text-left text-sm text-body hover:bg-hover",
					onClick: (t) => T(e)
				}, b(e.title || "Untitled conversation"), 9, dr))), 128)), x(u).conversations.value.length ? i("", !0) : (h(), a("p", fr, "No conversations yet."))])])) : i("", !0),
				o("main", {
					ref_key: "messagesEl",
					ref: m,
					class: "flex-1 space-y-3 overflow-y-auto p-4",
					"aria-live": "polite"
				}, [
					x(u).isLoadingConversation.value ? (h(), a("div", pr, "Loading conversation…")) : x(u).messages.value.length ? i("", !0) : (h(), a("div", mr, [c(_, {
						name: "SparklesIcon",
						class: "mx-auto mb-3 h-10 w-10 text-subtle"
					}), f[7] ||= o("p", null, "Ask for help with invoices, customers, or your business.", -1)])),
					(h(!0), a(e, null, v(x(u).messages.value, (e) => (h(), a("article", {
						key: e.id,
						class: p(["flex", e.role === "user" ? "justify-end" : "justify-start"])
					}, [e.role === "user" ? (h(), a("p", hr, b(e.content), 1)) : (h(), a("div", gr, [o("div", {
						class: "[&_a]:text-primary-500 [&_a]:underline [&_code]:rounded [&_code]:bg-surface [&_code]:px-1 [&_code]:py-0.5 [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-3 [&_pre]:mt-3 [&_pre]:overflow-x-auto [&_pre]:rounded [&_pre]:bg-surface [&_pre]:p-3 [&_table]:mt-3 [&_table]:w-full [&_table]:border-collapse [&_td]:border [&_td]:border-line-default [&_td]:px-2 [&_td]:py-1 [&_th]:border [&_th]:border-line-default [&_th]:bg-surface [&_th]:px-2 [&_th]:py-1 [&_th]:text-left [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-5",
						innerHTML: le(e.content)
					}, null, 8, _r), x(u).streamingMessageId.value === e.id ? (h(), a("span", vr)) : i("", !0)]))], 2))), 128)),
					x(u).isSending.value && x(u).streamingMessageId.value === null ? (h(), a("div", yr, [f[8] ||= o("span", {
						class: "h-2 w-2 animate-pulse rounded-full bg-primary-500",
						"aria-hidden": "true"
					}, null, -1), o("span", null, b(x(u).statusMessage.value), 1)])) : i("", !0),
					x(u).lastError.value ? (h(), a("p", br, b(x(u).lastError.value), 1)) : i("", !0)
				], 512),
				o("form", {
					class: "flex items-end gap-2 border-t border-line-default p-3",
					onSubmit: ae(E, ["prevent"])
				}, [re(o("textarea", {
					"onUpdate:modelValue": f[3] ||= (e) => d.value = e,
					rows: "2",
					class: "min-h-11 flex-1 resize-none rounded-md border border-line-default bg-surface px-3 py-2 text-sm text-body outline-none focus:ring-1 focus:ring-primary-500",
					placeholder: "Ask about your business…",
					disabled: !n.enabled || x(u).isSending.value,
					onKeydown: O
				}, null, 40, xr), [[w, d.value]]), x(u).isSending.value ? (h(), a("button", {
					key: 0,
					type: "button",
					class: "rounded-md border border-line-strong bg-surface-secondary px-3 py-2 text-sm font-medium text-heading hover:bg-hover",
					onClick: f[4] ||= (...e) => x(u).stopStreaming && x(u).stopStreaming(...e)
				}, "Stop")) : (h(), a("button", {
					key: 1,
					type: "submit",
					class: "rounded-md bg-btn-primary px-3 py-2 text-sm font-medium text-white hover:bg-btn-primary-hover disabled:cursor-not-allowed disabled:opacity-50",
					disabled: !n.enabled || !d.value.trim()
				}, "Send", 8, Sr))], 32)
			])])) : i("", !0)]);
		};
	}
}), wr = /* @__PURE__ */ l({
	__name: "AiHeaderAction",
	emits: ["open"],
	setup(e) {
		return (e, t) => {
			let n = y("BaseIcon");
			return h(), a("li", null, [o("button", {
				type: "button",
				class: "inline-flex items-center gap-1 rounded-md px-2 py-1 text-sm text-body hover:bg-hover",
				title: "AI Assistant",
				"aria-label": "Open AI Assistant",
				onClick: t[0] ||= (t) => e.$emit("open")
			}, [c(n, {
				name: "SparklesIcon",
				class: "h-5 w-5 text-primary-500"
			}), t[1] ||= o("span", { class: "hidden lg:inline" }, "AI", -1)])]);
		};
	}
}), Tr = ["disabled"], Er = {
	class: "w-full max-w-xl overflow-hidden rounded-lg bg-surface shadow-2xl",
	role: "dialog",
	"aria-modal": "true",
	"aria-labelledby": "ai-generate-title"
}, Dr = { class: "flex items-center justify-between border-b border-line-default px-5 py-4" }, Or = { class: "flex items-center gap-2" }, kr = ["disabled"], Ar = ["disabled"], jr = {
	key: 0,
	class: "flex cursor-pointer items-start gap-2 text-sm text-body"
}, Mr = {
	key: 1,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Nr = {
	key: 2,
	class: "rounded-md border border-line-default bg-surface-secondary p-3"
}, Pr = { class: "max-h-48 overflow-y-auto whitespace-pre-wrap break-words text-sm text-body" }, Fr = { class: "flex flex-wrap justify-end gap-2 border-t border-line-default p-4" }, Ir = ["disabled"], Lr = ["disabled"], Rr = ["disabled"], zr = ["disabled"], Br = ["disabled"], Vr = /* @__PURE__ */ l({
	__name: "AiTextAction",
	props: {
		client: { type: [Function, Object] },
		context: {},
		enabled: { type: Boolean },
		notify: { type: Function }
	},
	setup(l) {
		let u = l, d = _(!1), f = _(""), p = _(!1), m = _(""), g = _(!1), v = _(""), x = n(() => m.value.trim().length > 0);
		ne(d, (e) => {
			e || (f.value = "", p.value = !1, m.value = "", v.value = "");
		});
		async function S() {
			if (!(!f.value.trim() || g.value)) {
				g.value = !0, v.value = "", m.value = "";
				try {
					let { data: e } = await u.client.post(E.generate, {
						prompt: f.value.trim(),
						context: p.value ? u.context.getHtml() : void 0
					});
					e.text ? m.value = e.text : v.value = e.message ?? e.error ?? "The assistant could not generate text.";
				} catch (e) {
					v.value = Jn(e, "The assistant could not generate text.");
				} finally {
					g.value = !1;
				}
			}
		}
		function ee() {
			u.context.insertContent(m.value), u.notify("success", "AI text inserted."), d.value = !1;
		}
		function te() {
			u.context.replaceContent(m.value), u.notify("success", "Editor content replaced with AI text."), d.value = !1;
		}
		return (n, u) => {
			let _ = y("BaseIcon");
			return h(), a(e, null, [o("button", {
				type: "button",
				class: "inline-flex items-center gap-1 rounded px-2 py-1 text-xs text-body hover:bg-hover disabled:cursor-not-allowed disabled:opacity-50",
				disabled: !l.enabled,
				title: "Generate with AI",
				onClick: u[0] ||= (e) => d.value = !0
			}, [c(_, {
				name: "SparklesIcon",
				class: "h-4 w-4 text-primary-500"
			}), u[6] ||= s(" AI write ", -1)], 8, Tr), (h(), r(t, { to: "body" }, [d.value ? (h(), a("div", {
				key: 0,
				class: "fixed inset-0 z-50 grid place-items-center bg-black/30 p-4",
				role: "presentation",
				onMousedown: u[5] ||= ae((e) => d.value = !1, ["self"])
			}, [o("section", Er, [
				o("header", Dr, [o("div", Or, [c(_, {
					name: "SparklesIcon",
					class: "h-5 w-5 text-primary-500"
				}), u[7] ||= o("h2", {
					id: "ai-generate-title",
					class: "font-semibold text-heading"
				}, "Generate text", -1)]), o("button", {
					type: "button",
					class: "rounded p-1 text-muted hover:bg-hover hover:text-heading",
					"aria-label": "Close",
					disabled: g.value,
					onClick: u[1] ||= (e) => d.value = !1
				}, [c(_, {
					name: "XMarkIcon",
					class: "h-5 w-5"
				})], 8, kr)]),
				o("form", {
					class: "space-y-4 p-5",
					onSubmit: ae(S, ["prevent"])
				}, [
					u[11] ||= o("label", {
						class: "block text-sm font-medium text-heading",
						for: "ai-prompt"
					}, "What would you like to write?", -1),
					re(o("textarea", {
						id: "ai-prompt",
						"onUpdate:modelValue": u[2] ||= (e) => f.value = e,
						rows: "3",
						class: "w-full rounded-md border border-line-default bg-surface px-3 py-2 text-sm text-body outline-none focus:ring-1 focus:ring-primary-500",
						placeholder: "For example: Write a polite payment reminder",
						disabled: g.value,
						autofocus: ""
					}, null, 8, Ar), [[w, f.value]]),
					l.context.getHtml() ? (h(), a("label", jr, [
						re(o("input", {
							"onUpdate:modelValue": u[3] ||= (e) => p.value = e,
							type: "checkbox",
							class: "mt-1"
						}, null, 512), [[C, p.value]]),
						u[8] ||= s(),
						u[9] ||= o("span", null, [
							s("Use the current editor content as context"),
							o("br"),
							o("span", { class: "text-xs text-muted" }, "The content helps the assistant match the document’s tone and details.")
						], -1)
					])) : i("", !0),
					v.value ? (h(), a("p", Mr, b(v.value), 1)) : i("", !0),
					m.value ? (h(), a("section", Nr, [u[10] ||= o("p", { class: "mb-2 text-xs font-medium text-muted" }, "Preview", -1), o("p", Pr, b(m.value), 1)])) : i("", !0)
				], 32),
				o("footer", Fr, [
					o("button", {
						type: "button",
						class: "rounded px-3 py-2 text-sm text-body hover:bg-hover",
						disabled: g.value,
						onClick: u[4] ||= (e) => d.value = !1
					}, "Cancel", 8, Ir),
					x.value ? (h(), a("button", {
						key: 0,
						type: "button",
						class: "rounded border border-line-default px-3 py-2 text-sm text-body hover:bg-hover",
						disabled: g.value,
						onClick: te
					}, "Replace", 8, Lr)) : i("", !0),
					x.value ? (h(), a("button", {
						key: 1,
						type: "button",
						class: "rounded border border-line-default px-3 py-2 text-sm text-body hover:bg-hover",
						disabled: g.value,
						onClick: S
					}, "Regenerate", 8, Rr)) : i("", !0),
					x.value ? (h(), a("button", {
						key: 2,
						type: "button",
						class: "rounded bg-btn-primary px-3 py-2 text-sm font-medium text-white hover:bg-btn-primary-hover",
						disabled: g.value,
						onClick: ee
					}, "Insert", 8, zr)) : (h(), a("button", {
						key: 3,
						type: "button",
						class: "rounded bg-btn-primary px-3 py-2 text-sm font-medium text-white hover:bg-btn-primary-hover disabled:cursor-not-allowed disabled:opacity-50",
						disabled: g.value || !f.value.trim(),
						onClick: S
					}, b(g.value ? "Generating…" : "Generate"), 9, Br))
				])
			])], 32)) : i("", !0)]))], 64);
		};
	}
}), Hr = {
	key: 0,
	class: "p-6 text-sm text-muted"
}, Ur = {
	key: 1,
	class: "space-y-3 p-6"
}, Wr = { class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text" }, Gr = {
	key: 0,
	class: "border-b border-line-default pb-6"
}, Kr = { class: "flex cursor-pointer items-start gap-3" }, qr = ["checked", "disabled"], Jr = {
	key: 0,
	class: "mt-4 rounded bg-alert-success-bg p-3 text-sm text-alert-success-text"
}, Yr = {
	key: 1,
	class: "space-y-6"
}, Xr = { class: "flex cursor-pointer items-start gap-3" }, Zr = ["checked"], Qr = {
	key: 0,
	class: "space-y-5"
}, $r = { class: "block text-sm font-medium text-heading" }, ei = ["value"], ti = {
	key: 0,
	class: "-mt-3 text-xs text-muted"
}, ni = ["href"], ri = { class: "block text-sm font-medium text-heading" }, ii = { class: "mt-1 flex gap-2" }, ai = ["type", "placeholder"], oi = [
	"value",
	"placeholder",
	"onInput"
], si = ["value", "onChange"], ci = ["value"], li = { class: "border-t border-line-default pt-5" }, ui = { class: "mt-5 space-y-5" }, di = { class: "flex cursor-pointer gap-3" }, fi = ["checked"], pi = {
	key: 0,
	class: "mt-3 block text-sm text-body"
}, mi = { class: "flex cursor-pointer gap-3" }, hi = ["checked"], gi = {
	key: 0,
	class: "mt-3 block text-sm text-body"
}, _i = { id: "ai-models" }, vi = ["value"], yi = {
	key: 2,
	class: "flex flex-wrap items-center gap-3 border-t border-line-default pt-5"
}, bi = ["disabled"], xi = ["disabled"], Si = /* @__PURE__ */ l({
	__name: "AiConfigurationPage",
	props: {
		client: { type: [Function, Object] },
		scope: {},
		notify: { type: Function }
	},
	setup(t) {
		let l = t, u = {
			ai_enabled: "NO",
			ai_driver: "openrouter",
			ai_api_key: "",
			ai_base_url: "",
			ai_chat_enabled: "NO",
			ai_chat_model: "anthropic/claude-sonnet-4.6",
			ai_text_generation_enabled: "NO",
			ai_text_generation_model: "anthropic/claude-haiku-4.5"
		}, d = g({
			...u,
			use_custom_ai_config: "NO"
		}), f = _([]), p = _(!0), x = _(!1), S = _(!1), C = _(!1), ie = _(""), oe = n(() => l.scope === "admin" ? E.globalConfig : E.companyConfig), se = n(() => l.scope === "admin" ? E.globalTest : E.companyTest), ce = n(() => d.use_custom_ai_config === "YES"), D = n(() => d.ai_enabled === "YES"), O = n(() => f.value.find((e) => e.value === d.ai_driver)), le = n(() => O.value?.suggested_models ?? []), ue = n(() => O.value?.config_fields ?? []), de = n(() => /[•*]/.test(d.ai_api_key)), fe = n(() => l.scope === "admin" || ce.value);
		ne(() => d.ai_driver, (e, t) => {
			let n = f.value.find((e) => e.value === t), r = f.value.find((t) => t.value === e);
			if (!r) return;
			r.default_base_url && (!d.ai_base_url || d.ai_base_url === n?.default_base_url) && (d.ai_base_url = r.default_base_url);
			let i = new Set((n?.suggested_models ?? []).map((e) => e.value)), a = r.suggested_models ?? [];
			a.length > 0 && (!d.ai_chat_model || i.has(d.ai_chat_model)) && (d.ai_chat_model = a[0].value), a.length > 0 && (!d.ai_text_generation_model || i.has(d.ai_text_generation_model)) && (d.ai_text_generation_model = a[1]?.value ?? a[0].value);
		}), m(() => {
			pe();
		});
		async function pe() {
			p.value = !0, ie.value = "";
			try {
				let [{ data: e }, { data: t }] = await Promise.all([l.client.get(E.drivers), l.client.get(oe.value)]);
				f.value = e.ai_drivers, Object.assign(d, u, t);
			} catch (e) {
				ie.value = Jn(e, "Unable to load AI configuration."), l.notify("error", ie.value);
			} finally {
				p.value = !1;
			}
		}
		function me() {
			return { ...d };
		}
		function k() {
			if (!D.value) return null;
			if (!d.ai_driver) return "Choose an AI provider.";
			if (!d.ai_api_key && !de.value) return "Enter an API key.";
			if (d.ai_base_url) try {
				new URL(d.ai_base_url);
			} catch {
				return "Enter a valid base URL.";
			}
			return d.ai_chat_enabled === "YES" && !d.ai_chat_model.trim() ? "Choose a chat model." : d.ai_text_generation_enabled === "YES" && !d.ai_text_generation_model.trim() ? "Choose a text generation model." : null;
		}
		async function A() {
			let e = k();
			if (e) {
				l.notify("error", e);
				return;
			}
			x.value = !0;
			try {
				await l.client.post(oe.value, me()), l.notify("success", "AI settings saved.");
			} catch (e) {
				l.notify("error", Jn(e, "Unable to save AI settings."));
			} finally {
				x.value = !1;
			}
		}
		async function he(e) {
			let t = e.target.checked;
			if (d.use_custom_ai_config = t ? "YES" : "NO", !t) {
				x.value = !0;
				try {
					await l.client.post(oe.value, { use_custom_ai_config: "NO" }), l.notify("success", "This company now uses the global AI configuration.");
				} catch (e) {
					d.use_custom_ai_config = "YES", l.notify("error", Jn(e, "Unable to update the company configuration."));
				} finally {
					x.value = !1;
				}
			}
		}
		async function ge() {
			if (D.value) {
				S.value = !0;
				try {
					let { data: e } = await l.client.post(se.value, {
						ai_driver: d.ai_driver,
						ai_api_key: de.value ? void 0 : d.ai_api_key,
						ai_base_url: d.ai_base_url
					});
					e.success ? l.notify("success", e.message ?? "Connection successful.") : l.notify("error", e.message ?? e.error ?? "The connection test failed.");
				} catch (e) {
					l.notify("error", Jn(e, "The connection test failed."));
				} finally {
					S.value = !1;
				}
			}
		}
		function _e(e, t) {
			d[e] = t.target.checked ? "YES" : "NO";
		}
		function ve(e, t) {
			d[`ai_${e}`] = t.target.value;
		}
		return (n, l) => {
			let u = y("BasePageHeader"), m = y("BaseCard"), g = y("BasePage");
			return h(), r(g, null, {
				default: T(() => [c(u, { title: t.scope === "admin" ? "AI Assistant" : "AI Assistant configuration" }, null, 8, ["title"]), c(m, { class: "max-w-3xl" }, {
					default: T(() => [p.value ? (h(), a("div", Hr, "Loading AI configuration…")) : ie.value ? (h(), a("div", Ur, [o("p", Wr, b(ie.value), 1), o("button", {
						type: "button",
						class: "rounded bg-btn-primary px-3 py-2 text-sm text-white",
						onClick: pe
					}, "Try again")])) : (h(), a("form", {
						key: 2,
						class: "space-y-6 p-6",
						onSubmit: ae(A, ["prevent"])
					}, [
						t.scope === "company" ? (h(), a("section", Gr, [o("label", Kr, [o("input", {
							type: "checkbox",
							checked: ce.value,
							disabled: x.value,
							onChange: he
						}, null, 40, qr), l[8] ||= o("span", null, [o("span", { class: "block text-sm font-medium text-heading" }, "Use a company-specific AI configuration"), o("span", { class: "mt-1 block text-xs text-muted" }, "Override the global provider and models for this company.")], -1)]), ce.value ? i("", !0) : (h(), a("p", Jr, "This company is using the global AI configuration."))])) : i("", !0),
						fe.value ? (h(), a("div", Yr, [o("section", null, [o("label", Xr, [o("input", {
							type: "checkbox",
							checked: D.value,
							onChange: l[0] ||= (e) => _e("ai_enabled", e)
						}, null, 40, Zr), l[9] ||= o("span", null, [o("span", { class: "block text-sm font-medium text-heading" }, "Enable AI Assistant"), o("span", { class: "mt-1 block text-xs text-muted" }, "Allow this provider to power chat and editor text generation.")], -1)])]), D.value ? (h(), a("div", Qr, [
							o("label", $r, [l[10] ||= s("Provider ", -1), re(o("select", {
								"onUpdate:modelValue": l[1] ||= (e) => d.ai_driver = e,
								class: "mt-1 w-full rounded-md border border-line-default bg-surface px-3 py-2 text-body"
							}, [(h(!0), a(e, null, v(f.value, (e) => (h(), a("option", {
								key: e.value,
								value: e.value
							}, b(e.label), 9, ei))), 128))], 512), [[te, d.ai_driver]])]),
							O.value?.website ? (h(), a("p", ti, [
								l[11] ||= s("Get an API key from ", -1),
								o("a", {
									class: "text-primary-500 underline",
									href: O.value.website,
									target: "_blank",
									rel: "noopener noreferrer"
								}, b(O.value.label), 9, ni),
								l[12] ||= s(".", -1)
							])) : i("", !0),
							o("label", ri, [
								l[13] ||= s("API key ", -1),
								o("span", ii, [re(o("input", {
									"onUpdate:modelValue": l[2] ||= (e) => d.ai_api_key = e,
									type: C.value ? "text" : "password",
									autocomplete: "new-password",
									class: "min-w-0 flex-1 rounded-md border border-line-default bg-surface px-3 py-2 text-body",
									placeholder: de.value ? "Stored securely — enter a new key to replace it" : ""
								}, null, 8, ai), [[ee, d.ai_api_key]]), o("button", {
									type: "button",
									class: "rounded border border-line-default px-3 text-xs text-body hover:bg-hover",
									onClick: l[3] ||= (e) => C.value = !C.value
								}, b(C.value ? "Hide" : "Show"), 1)]),
								l[14] ||= o("span", { class: "mt-1 block text-xs font-normal text-muted" }, "Keys are stored securely. Leave the masked value unchanged to keep the current key.", -1)
							]),
							(h(!0), a(e, null, v(ue.value, (t) => (h(), a("label", {
								key: t.key,
								class: "block text-sm font-medium text-heading"
							}, [s(b(t.label) + " ", 1), t.type === "text" ? (h(), a("input", {
								key: 0,
								value: d[`ai_${t.key}`] ?? "",
								placeholder: t.default,
								class: "mt-1 w-full rounded-md border border-line-default bg-surface px-3 py-2 text-body",
								onInput: (e) => ve(t.key, e)
							}, null, 40, oi)) : (h(), a("select", {
								key: 1,
								value: d[`ai_${t.key}`] ?? "",
								class: "mt-1 w-full rounded-md border border-line-default bg-surface px-3 py-2 text-body",
								onChange: (e) => ve(t.key, e)
							}, [(h(!0), a(e, null, v(t.options, (e) => (h(), a("option", {
								key: e.value,
								value: e.value
							}, b(e.label), 9, ci))), 128))], 40, si))]))), 128)),
							o("section", li, [
								l[19] ||= o("h2", { class: "text-sm font-semibold text-heading" }, "AI capabilities", -1),
								l[20] ||= o("p", { class: "mt-1 text-xs text-muted" }, "Enable only the AI tools your team needs, and choose a model for each one.", -1),
								o("div", ui, [o("div", null, [o("label", di, [o("input", {
									type: "checkbox",
									checked: d.ai_chat_enabled === "YES",
									onChange: l[4] ||= (e) => _e("ai_chat_enabled", e)
								}, null, 40, fi), l[15] ||= o("span", { class: "text-sm font-medium text-heading" }, [s("Assistant chat"), o("span", { class: "mt-1 block text-xs font-normal text-muted" }, "Show the conversational AI drawer in company pages.")], -1)]), d.ai_chat_enabled === "YES" ? (h(), a("label", pi, [l[16] ||= s("Chat model", -1), re(o("input", {
									"onUpdate:modelValue": l[5] ||= (e) => d.ai_chat_model = e,
									list: "ai-models",
									class: "mt-1 w-full rounded-md border border-line-default bg-surface px-3 py-2"
								}, null, 512), [[w, d.ai_chat_model]])])) : i("", !0)]), o("div", null, [o("label", mi, [o("input", {
									type: "checkbox",
									checked: d.ai_text_generation_enabled === "YES",
									onChange: l[6] ||= (e) => _e("ai_text_generation_enabled", e)
								}, null, 40, hi), l[17] ||= o("span", { class: "text-sm font-medium text-heading" }, [s("Editor text generation"), o("span", { class: "mt-1 block text-xs font-normal text-muted" }, "Add AI writing tools to rich-text editors.")], -1)]), d.ai_text_generation_enabled === "YES" ? (h(), a("label", gi, [l[18] ||= s("Text generation model", -1), re(o("input", {
									"onUpdate:modelValue": l[7] ||= (e) => d.ai_text_generation_model = e,
									list: "ai-models",
									class: "mt-1 w-full rounded-md border border-line-default bg-surface px-3 py-2"
								}, null, 512), [[w, d.ai_text_generation_model]])])) : i("", !0)])]),
								o("datalist", _i, [(h(!0), a(e, null, v(le.value, (e) => (h(), a("option", {
									key: e.value,
									value: e.value
								}, b(e.label), 9, vi))), 128))])
							])
						])) : i("", !0)])) : i("", !0),
						fe.value ? (h(), a("footer", yi, [o("button", {
							type: "submit",
							class: "rounded bg-btn-primary px-4 py-2 text-sm font-medium text-white hover:bg-btn-primary-hover disabled:opacity-50",
							disabled: x.value
						}, b(x.value ? "Saving…" : "Save settings"), 9, bi), D.value ? (h(), a("button", {
							key: 0,
							type: "button",
							class: "rounded border border-line-default px-4 py-2 text-sm text-body hover:bg-hover disabled:opacity-50",
							disabled: x.value || S.value,
							onClick: ge
						}, b(S.value ? "Testing…" : "Test connection"), 9, xi)) : i("", !0)])) : i("", !0)
					], 32))]),
					_: 1
				})]),
				_: 1
			});
		};
	}
});
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
	let r = _(!1), i = _(!1), a = _(!1), o = _(!1), s = _(!1), c = _(0), d = (e, t) => {
		n.notify(e, t);
	}, f = async (e = !1) => {
		try {
			let t = e ? E.adminCapabilities : E.capabilities, { data: s } = await n.client.get(t);
			r.value = !!s.chat, i.value = !!s.text_generation, a.value = !!s.can_manage_company, o.value = !!s.can_manage_global;
		} catch {
			r.value = !1, i.value = !1, a.value = !1, o.value = !1;
		}
	};
	n.addMessages({ en: { ai_assistant: {
		title: "AI Assistant",
		chat: {
			new_conversation: "New conversation",
			empty: "No conversations yet.",
			thinking: "Thinking…"
		},
		settings: {
			saved: "AI settings saved.",
			connection_success: "Connection successful."
		}
	} } }), n.on("bootstrap:completed", ({ adminMode: e }) => {
		f(e);
	}), n.on("company:changing", () => {
		s.value = !1, c.value += 1, r.value = !1, i.value = !1;
	}), n.on("company:changed", ({ companyId: e }) => {
		f(e === null);
	}), n.registerHeaderAction({
		id: "ai-assistant.header",
		priority: 20,
		visible: () => r.value,
		component: l({ setup: () => () => u(wr, { onOpen: () => {
			s.value = !0;
		} }) })
	}), n.registerCompanyLayoutOverlay({
		id: "ai-assistant.overlay",
		component: l({ setup: () => () => u(Cr, {
			key: c.value,
			open: s.value,
			enabled: r.value,
			client: n.client,
			notify: d,
			"onUpdate:open": (e) => {
				s.value = e;
			}
		}) })
	}), n.registerRichEditorToolbarAction({
		id: "ai-assistant.editor",
		visible: () => i.value,
		component: l({
			props: { context: {
				type: Object,
				required: !0
			} },
			setup: (e) => () => u(Vr, {
				context: e.context,
				enabled: i.value,
				client: n.client,
				notify: d
			})
		})
	}), Ci(n, "admin", o, d), Ci(n, "company", a, d);
});
function Ci(e, t, n, r) {
	let i = {
		id: `ai-assistant.${t}-settings`,
		title: "AI Assistant",
		icon: "SparklesIcon",
		path: "ai-assistant",
		priority: 80,
		visible: () => n.value,
		component: l({ setup: () => () => u(Si, {
			client: e.client,
			scope: t,
			notify: r
		}) })
	};
	t === "admin" ? e.registerAdminSettingsPage(i) : e.registerCompanySettingsPage(i);
}
//#endregion
