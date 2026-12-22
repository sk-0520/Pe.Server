/** @jest-environment jsdom */
import type { EditorProps } from "@monaco-editor/react";
import { act, createElement, type ReactNode } from "react";
import { createRoot, type Root } from "react-dom/client";
import { ToolJsonPage } from "../../scripts/component/pages/Tool/ToolJsonPage";
import * as dom from "../../scripts/core/dom";

jest.mock("../../scripts/component/pages/DefaultPage", () => ({
	DefaultPage: ({ children }: { children?: ReactNode }) => children,
}));

jest.mock("@monaco-editor/react", () => ({
	__esModule: true,
	loader: { config: jest.fn() },
	default: ({ value, onChange, options }: EditorProps) =>
		createElement("textarea", {
			"aria-label": options?.ariaLabel,
			value,
			readOnly: options?.readOnly,
			onChange: (event: { target: { value: string } }) =>
				onChange?.(event.target.value, {
					changes: [],
					eol: "\n",
					versionId: 1,
					isUndoing: false,
					isRedoing: false,
					isFlush: false,
					isEolChange: false,
					detailedReasonsChangeLengths: [],
				}),
		}),
}));

describe("ToolJsonPage", () => {
	let container: HTMLDivElement;
	let root: Root;

	beforeAll(() => {
		Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
	});

	beforeEach(() => {
		jest.resetAllMocks();
		container = document.createElement("div");
		document.body.appendChild(container);
		root = createRoot(container);
		act(() => root.render(createElement(ToolJsonPage)));
	});

	afterEach(() => {
		act(() => root.unmount());
		container.remove();
	});

	function enterInput(value: string): void {
		const input = dom.requireSelector(
			container,
			'textarea[aria-label="input"]',
		);
		const setter = Object.getOwnPropertyDescriptor(
			HTMLTextAreaElement.prototype,
			"value",
		)?.set;
		if (!setter) {
			throw new Error("Missing textarea value setter");
		}
		act(() => {
			setter.call(input, value);
			input.dispatchEvent(new Event("input", { bubbles: true }));
		});
	}

	function selectKind(kind: "format" | "minify"): void {
		const radio = dom.requireSelector(
			container,
			`input[value="${kind}"]`,
			HTMLInputElement,
		);
		act(() => radio.click());
	}

	async function submit(): Promise<Event> {
		const event = new Event("submit", { bubbles: true, cancelable: true });
		await act(async () => {
			dom.requireSelector(container, "form").dispatchEvent(event);
		});
		return event;
	}

	function result(): HTMLTextAreaElement | null {
		return container.querySelector('textarea[aria-label="結果"]');
	}

	test("groups the input and type controls in a description list", () => {
		const groups = container.querySelectorAll("form dl > div");
		expect(groups).toHaveLength(2);
		expect(groups[0].querySelector("dt")?.textContent).toBe("input");
		expect(
			groups[0].querySelector('dd textarea[aria-label="input"]'),
		).not.toBeNull();
		expect(groups[1].querySelector("dt")?.textContent).toBe("type");
		expect(
			groups[1].querySelector('dd [role="radiogroup"]'),
		).not.toBeNull();
	});

	test("formats locally with four spaces and preserves empty objects and Unicode", async () => {
		enterInput('{"name":"日本語","empty":{},"items":[]}');
		selectKind("format");
		expect((await submit()).defaultPrevented).toBe(true);
		expect(result()?.value).toBe(
			'{\n    "name": "日本語",\n    "empty": {},\n    "items": []\n}',
		);
		expect(result()?.readOnly).toBe(true);
	});

	test.each([
		[' { "ok": true, "text": "a b" } ', '{"ok":true,"text":"a b"}'],
		["null", "null"],
		["false", "false"],
		["0", "0"],
		['""', '""'],
	])("minifies JSON including scalar input %s", async (input, expected) => {
		enterInput(input);
		selectKind("minify");
		await submit();
		expect(result()?.value).toBe(expected);
	});

	test("reports empty input and a missing selection", async () => {
		enterInput(" \n ");
		await submit();
		expect(container.querySelectorAll('form [role="alert"]')).toHaveLength(
			2,
		);
		expect(container.textContent).toContain("未入力です");
		expect(result()).toBeNull();
	});

	test("preserves invalid input and selection while clearing an earlier result", async () => {
		selectKind("format");
		enterInput("{}");
		await submit();
		expect(result()).not.toBeNull();
		enterInput('{"invalid":}');
		await submit();
		expect(result()).toBeNull();
		expect(
			container.querySelector('form [role="alert"]')?.textContent,
		).toBeTruthy();
		expect(
			dom.requireSelector(
				container,
				'textarea[aria-label="input"]',
				HTMLTextAreaElement,
			).value,
		).toBe('{"invalid":}');
		expect(
			dom.requireSelector(
				container,
				'input[value="format"]',
				HTMLInputElement,
			).checked,
		).toBe(true);
	});

	test("clears previous errors after correcting the input and type", async () => {
		await submit();
		expect(container.querySelectorAll('form [role="alert"]')).toHaveLength(
			2,
		);
		enterInput('{"ok":true}');
		selectKind("format");
		await submit();
		expect(container.querySelectorAll('form [role="alert"]')).toHaveLength(
			0,
		);
		expect(result()?.value).toContain('"ok": true');
	});

	test("clears an earlier result when a new input is empty", async () => {
		enterInput("{}");
		selectKind("format");
		await submit();
		expect(result()).not.toBeNull();
		enterInput(" ");
		await submit();
		expect(result()).toBeNull();
		expect(
			container.querySelector('form [role="alert"]')?.textContent,
		).toBe("未入力です");
	});

	test("copies the result", async () => {
		enterInput('{"ok": true}');
		selectKind("minify");
		await submit();
		const button = container.querySelector<HTMLButtonElement>(
			'button[aria-label="コピー"]',
		);
		if (!button) {
			throw new Error("Missing copy button");
		}
		expect(button.parentElement?.querySelector("h2")?.textContent).toBe(
			"結果",
		);
		const originalClipboard = Object.getOwnPropertyDescriptor(
			navigator,
			"clipboard",
		);
		const writeText = jest.fn().mockResolvedValue(undefined);
		Object.defineProperty(navigator, "clipboard", {
			configurable: true,
			value: { writeText },
		});
		try {
			await act(async () => button.click());
			expect(writeText).toHaveBeenCalledWith('{"ok":true}');
		} finally {
			if (originalClipboard) {
				Object.defineProperty(
					navigator,
					"clipboard",
					originalClipboard,
				);
			} else {
				Reflect.deleteProperty(navigator, "clipboard");
			}
		}
	});
});
