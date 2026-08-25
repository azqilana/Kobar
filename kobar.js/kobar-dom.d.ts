// kobar-dom.d.ts
// Type declarations untuk kobar-dom

export interface KobarEl {
  // — Proxy DSL —
  [key: string]: any;

  // — Class —
  onClass(nama: string): this;
  offClass(nama: string): this;
  toggleClass(nama: string): this;
  replaceClass(oldNama: string, newNama: string): this;
  checkClass(nama: string): boolean;

  // — Style —
  onStyle(property: string, value: string): this;
  offStyle(property: string): this;
  getStyle(property: string): string | null;

  // — Content —
  setText(value: string): this;
  getText(): string | null;
  setHtml(value: string): this;
  getHtml(): string | null;

  // — Attr —
  onAttr(nama: string, value: string): this;
  offAttr(nama: string): this;
  getAttr(nama: string): string | null;
  checkAttr(nama: string): boolean;

  // — Data —
  setData(key: string, value: string): this;
  getData(key: string): string | null;
  removeData(key: string): this;

  // — Events —
  onTheEvents(event: string, action: EventListener): this;
  offTheEvents(event: string, action: EventListener): this;
  onTheEach(callback: (el: KobarEl, index: number) => void): this;

  // — Traversal —
  goToParent(): KobarEl;
  goToNext(): KobarEl;
  goToPrev(): KobarEl;
  goToFirstChild(): KobarEl;
  goToLastChild(): KobarEl;
  goToClosest(selector: string): KobarEl;
  goToChildren(index?: number): KobarEl;
  goToSiblings(index?: number): KobarEl;

  // — Insertion —
  putInside(nodeOrString: string | Node): this;
  putInsideFirst(nodeOrString: string | Node): this;
  putBefore(nodeOrString: string | Node): this;
  putAfter(nodeOrString: string | Node): this;
  takeOut(): this;
  swapWith(nodeOrString: string | Node): this;

  // — Form & Input —
  getValue(): string | null;
  setValue(val: string): this;
  clearValue(): this;
  focusIt(): this;
  blurIt(): this;
  checkIfEmpty(): boolean;
  serializeIt(): Record<string, string | boolean>;

  // — Scroll —
  scrollTo(options?: ScrollIntoViewOptions): this;
  scrollUp(): this;
  scrollDown(): this;
  getScrollTop(): number;

  // — Animasi & Visibility —
  showIt(display?: string): this;
  hideIt(): this;
  fadeIn(duration?: number): this;
  fadeOut(duration?: number): this;
  checkIfVisible(): boolean;

  // — Ukuran & Posisi —
  getSize(): { width: number; height: number };
  getPosition(): { top: number; left: number; right: number; bottom: number };
  getRect(): DOMRect | null;

  // — Clone & Clipboard —
  cloneIt(deep?: boolean): KobarEl;
  copyTextToClipboard(): this;

  // — Utilitas —
  getTag(): string | null;
  matches(selector: string): boolean;
  getRaw(): Element | null;
  checkIfExists(): boolean;
}

export interface KobarElBuilder {
  data(obj: Record<string, any>): this;
  done(): { string: string; node: DocumentFragment };
}

export interface KobarDOMInstance {
  /**
   * Seleksi elemen via CSS selector
   * Kobar.getElement('#btn')
   * Kobar.getElement('#a', '#b', '#c') — return array
   * Kobar.getElement('all:.card')
   */
  getElement(...selectors: string[]): KobarEl | KobarEl[];

  /**
   * Seleksi via method name
   * Kobar.getElementByIdMainBtn()
   * Kobar.getElementClassCard()
   * Kobar.getElementTagDiv()
   * Kobar.getElementAllCard()
   */
  [key: `getElement${string}`]: () => KobarEl;

  /**
   * Builder elemen — opsi lengkap
   * Kobar.build({ tag: 'div', class: 'card', children: 'Halo' }).done()
   */
  build(options?: {
    tag?: string;
    class?: string;
    attr?: Record<string, string>;
    children?: string | Array<any>;
  }): KobarElBuilder;

  /**
   * Builder via method name
   * Kobar.buildDiv({ children: 'Halo' }).done()
   * Kobar.buildDivWithClassThisCard().done()
   */
  [key: `build${string}`]: (options?: Record<string, any>) => KobarElBuilder;
}

declare const Kobar: KobarDOMInstance;
export default Kobar;
