/** @jest-environment jsdom */
import type { EditorProps } from "@monaco-editor/react";
import { act, createElement, type ReactNode } from "react";
import { createRoot, type Root } from "react-dom/client";
import { ToolJsonPage } from "../../scripts/component/pages/Tool/ToolJsonPage";
import { copyText } from "../../scripts/core/clipboard";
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

jest.mock("../../scripts/core/clipboard", () => ({
	copyText: jest.fn(),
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

	function submit(): Event {
		const event = new Event("submit", { bubbles: true, cancelable: true });
		act(() => dom.requireSelector(container, "form").dispatchEvent(event));
		return event;
	}

	function result(): HTMLTextAreaElement | null {
		return container.querySelector('textarea[aria-label="結果"]');
	}

	test("formats locally with four spaces and preserves empty objects and Unicode", () => {
		enterInput('{"name":"日本語","empty":{},"items":[]}');
		selectKind("format");
		expect(submit().defaultPrevented).toBe(true);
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
	])("minifies JSON including scalar input %s", (input, expected) => {
		enterInput(input);
		selectKind("minify");
		submit();
		expect(result()?.value).toBe(expected);
	});

	test("reports empty input and a missing selection", () => {
		enterInput(" \n ");
		submit();
		expect(container.querySelectorAll('[role="alert"]')).toHaveLength(2);
		expect(container.textContent).toContain("未入力です");
		expect(result()).toBeNull();
	});

	test("preserves invalid input and selection while clearing an earlier result", () => {
		selectKind("format");
		enterInput("{}");
		submit();
		expect(result()).not.toBeNull();
		enterInput('{"invalid":}');
		submit();
		expect(result()).toBeNull();
		expect(container.querySelector('[role="alert"]')?.textContent).not.toBe(
			"",
		);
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

	test("copies the result and reports clipboard failures", async () => {
		enterInput('{"ok": true}');
		selectKind("minify");
		submit();
		const button = Array.from(container.querySelectorAll("button")).find(
			(element) => element.textContent === "コピー",
		);
		if (!button) {
			throw new Error("Missing copy button");
		}
		expect(button.parentElement?.querySelector("h2")?.textContent).toBe(
			"結果",
		);
		jest.mocked(copyText).mockResolvedValueOnce();
		await act(async () => button.click());
		expect(copyText).toHaveBeenCalledWith('{"ok":true}');
		expect(container.textContent).toContain("コピーしました");
		jest.mocked(copyText).mockRejectedValueOnce(
			new Error("Clipboard unavailable"),
		);
		await act(async () => button.click());
		expect(container.textContent).toContain("Clipboard unavailable");
		expect(container.textContent).not.toContain("コピーしました");
	});
});
