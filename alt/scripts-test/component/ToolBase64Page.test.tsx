/** @jest-environment jsdom */

import { TextDecoder, TextEncoder } from "node:util";
import type { EditorProps } from "@monaco-editor/react";
import { act, type ReactNode } from "react";
import { createRoot, type Root } from "react-dom/client";
import { ToolBase64Page } from "../../scripts/component/pages/Tool/ToolBase64Page";
import * as dom from "../../scripts/core/dom";

jest.mock("../../scripts/component/pages/DefaultPage", () => ({
	DefaultPage: ({ children }: { children?: ReactNode }) => children,
}));

jest.mock("@monaco-editor/react", () => ({
	__esModule: true,
	loader: { config: jest.fn() },
	default: ({ value, onChange, options }: EditorProps) => (
		<textarea
			aria-label={options?.ariaLabel}
			value={value}
			readOnly={options?.readOnly}
			onChange={(event) =>
				onChange?.(event.target.value, {
					changes: [],
					eol: "\n",
					versionId: 1,
					isUndoing: false,
					isRedoing: false,
					isFlush: false,
					isEolChange: false,
					detailedReasonsChangeLengths: [],
				})
			}
		/>
	),
}));

class TestTextDecoder extends TextDecoder {
	decode(...args: Parameters<TextDecoder["decode"]>): string {
		try {
			return super.decode(...args);
		} catch (error) {
			if (
				typeof error === "object" &&
				error !== null &&
				"code" in error &&
				error.code === "ERR_ENCODING_INVALID_ENCODED_DATA"
			) {
				throw new TypeError("Invalid UTF-8");
			}
			throw error;
		}
	}
}

describe("ToolBase64Page", () => {
	let container: HTMLDivElement;
	let root: Root;

	beforeAll(() => {
		Object.assign(globalThis, {
			IS_REACT_ACT_ENVIRONMENT: true,
			TextEncoder,
			TextDecoder: TestTextDecoder,
		});
	});

	beforeEach(() => {
		container = document.createElement("div");
		document.body.appendChild(container);
		root = createRoot(container);
		act(() => root.render(<ToolBase64Page />));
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

	function selectDecode(): void {
		act(() =>
			dom
				.requireSelector(
					container,
					'input[value="decode"]',
					HTMLInputElement,
				)
				.click(),
		);
	}

	async function submit(): Promise<void> {
		await act(async () => {
			dom.requireSelector(container, "form").dispatchEvent(
				new Event("submit", { bubbles: true, cancelable: true }),
			);
		});
	}

	function result(): HTMLTextAreaElement | null {
		return container.querySelector('textarea[aria-label="結果"]');
	}

	test("encodes UTF-8 by default, including newlines", async () => {
		expect(
			dom.requireSelector(
				container,
				'input[value="encode"]',
				HTMLInputElement,
			).checked,
		).toBe(true);
		enterInput(" あ\nPe ");
		await submit();
		expect(result()?.value).toBe("44GCClBl");
		expect(result()?.readOnly).toBe(true);
	});

	test("decodes UTF-8 and preserves a byte order mark", async () => {
		selectDecode();
		enterInput("77u/44GCClBl");
		await submit();
		expect(result()?.value).toBe("\uFEFFあ\nPe");
	});

	test.each([
		["???", "Base64形式が正しくありません"],
		["/w==", "UTF-8としてデコードできません"],
	])(
		"reports invalid decode input %s and clears an earlier result",
		async (input, message) => {
			enterInput("Pe");
			await submit();
			expect(result()?.value).toBe("UGU=");
			selectDecode();
			enterInput(input);
			await submit();
			expect(result()).toBeNull();
			expect(
				container.querySelector('form [role="alert"]')?.textContent,
			).toBe(message);
			enterInput("44GC");
			await submit();
			expect(result()?.value).toBe("あ");
			expect(container.querySelector('form [role="alert"]')).toBeNull();
		},
	);

	test("rejects empty input and clears an earlier result", async () => {
		enterInput("Pe");
		await submit();
		enterInput(" \n ");
		await submit();
		expect(result()).toBeNull();
		expect(
			container.querySelector('form [role="alert"]')?.textContent,
		).toBe("未入力です");
	});

	test("copies the result", async () => {
		enterInput("あ");
		await submit();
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
			const button = dom.requireSelector(
				container,
				'button[aria-label="コピー"]',
				HTMLButtonElement,
			);
			await act(async () => button.click());
			expect(writeText).toHaveBeenCalledWith("44GC");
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
