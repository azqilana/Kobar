<?php

namespace Kobar\Core;

/**
 * ScriptRegistry — menyimpan semua event binding yang dipasang ke Node.
 */
class ScriptRegistry {
    private static array $bindings = [];

    public static function add(string $selector, string $event, string $js): void {
        self::$bindings[] = [
            'selector' => $selector,
            'event'    => $event,
            'js'       => $js,
        ];
    }

    public static function all(): array {
        return self::$bindings;
    }

    public static function flush(): void {
        self::$bindings = [];
    }

    /**
     * Compile semua binding jadi satu <script> tag.
     */
    public static function compile(): string {
        if (empty(self::$bindings)) return '';

        $js = "<script>\n(function() {\n";

        foreach (self::$bindings as $binding) {
            $selector = addslashes($binding['selector']);
            $event    = addslashes($binding['event']);
            $body     = trim($binding['js']);

            $js .= <<<JS
  (function() {
    var el = document.querySelector('{$selector}');
    if (el) el.addEventListener('{$event}', function(event) {
      var self = this;
      {$body}
    });
  })();

JS;
        }

        $js .= "})();\n</script>";
        return $js;
    }
}

/**
 * action — koleksi lengkap aksi JS siap pakai.
 * Developer tidak perlu tulis JS sama sekali.
 *
 * Cara pakai:
 *   $btn->on('click', action::alert('Halo!'))
 *   $menu->on('click', action::toggleClass('open'))
 *   $form->on('submit', action::prevent())
 */
class action {

    // ── Internal helper ───────────────────────────────────────────────────────

    /**
     * Resolve target selector.
     * Null → pakai 'self' (element yang di-trigger)
     * String → querySelector ke element lain
     */
    private static function target(?string $selector): string {
        if ($selector === null) return 'self';
        $sel = addslashes($selector);
        return "document.querySelector('{$sel}')";
    }

    // ── DOM — Class ───────────────────────────────────────────────────────────

    /** Toggle class di element */
    public static function toggleClass(string $class, ?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.classList.toggle('{$class}');";
    }

    /** Tambah class ke element */
    public static function addClass(string $class, ?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.classList.add('{$class}');";
    }

    /** Hapus class dari element */
    public static function removeClass(string $class, ?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.classList.remove('{$class}');";
    }

    /** Replace class lama dengan class baru */
    public static function replaceClass(string $from, string $to, ?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.classList.replace('{$from}','{$to}');";
    }

    // ── DOM — Visibility ──────────────────────────────────────────────────────

    /** Sembunyikan element (display: none) */
    public static function hide(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.style.display='none';";
    }

    /** Tampilkan element */
    public static function show(string $display = 'block', ?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.style.display='{$display}';";
    }

    /** Toggle visibility element */
    public static function toggle(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.style.display = t.style.display==='none' ? '' : 'none';";
    }

    /** Hapus element dari DOM */
    public static function remove(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.remove();";
    }

    // ── DOM — Content ─────────────────────────────────────────────────────────

    /** Set teks element */
    public static function setText(string $text, ?string $target = null): string {
        $t    = self::target($target);
        $text = addslashes($text);
        return "var t={$t}; if(t) t.innerText='{$text}';";
    }

    /** Set HTML element */
    public static function setHtml(string $html, ?string $target = null): string {
        $t    = self::target($target);
        $html = addslashes($html);
        return "var t={$t}; if(t) t.innerHTML='{$html}';";
    }

    /** Set teks sementara lalu kembalikan ke semula */
    public static function setTextTemp(string $text, int $ms = 1500, ?string $target = null): string {
        $t    = self::target($target);
        $text = addslashes($text);
        return "var t={$t}; if(t){ var o=t.innerText; t.innerText='{$text}'; setTimeout(function(){ t.innerText=o; },{$ms}); }";
    }

    // ── DOM — Attribute ───────────────────────────────────────────────────────

    /** Set atribut element */
    public static function setAttr(string $attr, string $value, ?string $target = null): string {
        $t     = self::target($target);
        $attr  = addslashes($attr);
        $value = addslashes($value);
        return "var t={$t}; if(t) t.setAttribute('{$attr}','{$value}');";
    }

    /** Hapus atribut element */
    public static function removeAttr(string $attr, ?string $target = null): string {
        $t    = self::target($target);
        $attr = addslashes($attr);
        return "var t={$t}; if(t) t.removeAttribute('{$attr}');";
    }

    /** Toggle atribut disabled */
    public static function toggleDisabled(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.disabled=!t.disabled;";
    }

    /** Set CSS property langsung */
    public static function setCss(string $prop, string $value, ?string $target = null): string {
        $t     = self::target($target);
        $prop  = addslashes($prop);
        $value = addslashes($value);
        return "var t={$t}; if(t) t.style['{$prop}']='{$value}';";
    }

    // ── DOM — Focus & Form ────────────────────────────────────────────────────

    /** Focus ke element */
    public static function focus(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.focus();";
    }

    /** Blur (unfocus) element */
    public static function blur(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.blur();";
    }

    /** Submit form */
    public static function submit(?string $target = null): string {
        $t = self::target($target);
        return "event.preventDefault(); var t={$t}; if(t) t.submit();";
    }

    /** Reset form */
    public static function reset(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) t.reset();";
    }

    /** Set value input */
    public static function setValue(string $value, ?string $target = null): string {
        $t     = self::target($target);
        $value = addslashes($value);
        return "var t={$t}; if(t) t.value='{$value}';";
    }

    // ── Event ─────────────────────────────────────────────────────────────────

    /** preventDefault */
    public static function prevent(): string {
        return "event.preventDefault();";
    }

    /** stopPropagation */
    public static function stop(): string {
        return "event.stopPropagation();";
    }

    /** preventDefault + stopPropagation */
    public static function preventAndStop(): string {
        return "event.preventDefault(); event.stopPropagation();";
    }

    // ── Browser ───────────────────────────────────────────────────────────────

    /** alert() */
    public static function alert(string $message): string {
        $message = addslashes($message);
        return "alert('{$message}');";
    }

    /** confirm() — jalankan aksi JS lain kalau user klik OK */
    public static function confirm(string $message, string $thenJs = ''): string {
        $message = addslashes($message);
        $then    = $thenJs ? "if(ok){ {$thenJs} }" : '';
        return "var ok=confirm('{$message}'); {$then}";
    }

    /** Redirect ke URL */
    public static function redirect(string $url): string {
        $url = addslashes($url);
        return "window.location.href='{$url}';";
    }

    /** Reload halaman */
    public static function reload(): string {
        return "window.location.reload();";
    }

    /** Buka URL di tab baru */
    public static function openTab(string $url): string {
        $url = addslashes($url);
        return "window.open('{$url}','_blank');";
    }

    /** Scroll ke top */
    public static function scrollTop(): string {
        return "window.scrollTo({top:0,behavior:'smooth'});";
    }

    /** Scroll ke element tertentu */
    public static function scrollTo(string $selector): string {
        $sel = addslashes($selector);
        return "var t=document.querySelector('{$sel}'); if(t) t.scrollIntoView({behavior:'smooth'});";
    }

    /** Copy teks ke clipboard */
    public static function copyText(string $text): string {
        $text = addslashes($text);
        return "navigator.clipboard.writeText('{$text}');";
    }

    /** Copy innerText element ke clipboard */
    public static function copyInnerText(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) navigator.clipboard.writeText(t.innerText);";
    }

    /** Copy value input ke clipboard */
    public static function copyValue(?string $target = null): string {
        $t = self::target($target);
        return "var t={$t}; if(t) navigator.clipboard.writeText(t.value);";
    }

    // ── Storage ───────────────────────────────────────────────────────────────

    /** Simpan ke localStorage */
    public static function localSet(string $key, string $value): string {
        $key   = addslashes($key);
        $value = addslashes($value);
        return "localStorage.setItem('{$key}','{$value}');";
    }

    /** Hapus dari localStorage */
    public static function localRemove(string $key): string {
        $key = addslashes($key);
        return "localStorage.removeItem('{$key}');";
    }

    // ── Combine — gabung beberapa aksi sekaligus ──────────────────────────────

    /**
     * Jalankan beberapa aksi sekaligus.
     *
     * $btn->on('click', action::combine(
     *     action::prevent(),
     *     action::addClass('loading'),
     *     action::setText('Memuat...'),
     * ))
     */
    public static function combine(string ...$actions): string {
        return implode("\n      ", $actions);
    }
}
