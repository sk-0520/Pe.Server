/** @jest-environment jsdom */
import { act, createElement } from "react";
import { createRoot, type Root } from "react-dom/client";
import { renderToStaticMarkup } from "react-dom/server";
import {
	CopyButton,
	type CopyButtonProps,
} from "../../scripts/component/CopyButton";

function renderButton(props: Omit<CopyButtonProps, "content">): HTMLElement {
	const container = document.createElement("div");
	container.innerHTML = renderToStaticMarkup(
		createElement(CopyButton, { content: "text", ...props }),
	);
	const button = container.querySelector("button");
	if (!button) {
		throw new Error("Missing copy button");
	}
	return button;
}

describe("CopyButton", () => {
	test("shows the copy icon by default with an accessible name", () => {
		const button = renderButton({});
		expect(button.querySelector("svg")).not.toBeNull();
		expect(button.getAttribute("aria-label")).toBe("コピー");
	});

	describe("CopyButton notifications", () => {
		let container: HTMLDivElement;
		let root: Root;
		let writeText: jest.Mock<Promise<void>, [string]>;
		let originalClipboard: PropertyDescriptor | undefined;

		beforeAll(() => {
			Object.assign(globalThis, { IS_REACT_ACT_ENVIRONMENT: true });
		});

		beforeEach(() => {
			jest.useFakeTimers();
			originalClipboard = Object.getOwnPropertyDescriptor(
				navigator,
				"clipboard",
			);
			writeText = jest.fn<Promise<void>, [string]>().mockResolvedValue();
			Object.defineProperty(navigator, "clipboard", {
				configurable: true,
				value: { writeText },
			});
			container = document.createElement("div");
			document.body.appendChild(container);
			root = createRoot(container);
			act(() =>
				root.render(
					createElement(CopyButton, { content: () => "コピー内容" }),
				),
			);
		});

		afterEach(() => {
			act(() => root.unmount());
			container.remove();
			if (originalClipboard) {
				Object.defineProperty(
					navigator,
					"clipboard",
					originalClipboard,
				);
			} else {
				Reflect.deleteProperty(navigator, "clipboard");
			}
			jest.useRealTimers();
			jest.restoreAllMocks();
		});

		async function click(): Promise<void> {
			const button = container.querySelector("button");
			if (!button) {
				throw new Error("Missing copy button");
			}
			await act(async () => button.click());
		}

		function message(): string {
			return (
				document.body.querySelector('[role="tooltip"]')?.textContent ??
				""
			);
		}

		test("restarts the notification duration on consecutive copies", async () => {
			await click();
			expect(writeText).toHaveBeenCalledWith("コピー内容");
			expect(message()).toBe("コピーしました");
			act(() => jest.advanceTimersByTime(1500));
			await click();
			act(() => jest.advanceTimersByTime(500));
			expect(message()).toBe("コピーしました");
			act(() => jest.advanceTimersByTime(1500));
			expect(message()).toBe("");
		});

		test("reports clipboard failures without exposing raw errors", async () => {
			const error = new Error("clipboard denied");
			const log = jest
				.spyOn(console, "error")
				.mockImplementation(() => {});
			writeText.mockRejectedValueOnce(error);
			await click();
			expect(log).toHaveBeenCalledWith(error);
			expect(message()).toBe("コピーに失敗しました");
			act(() => jest.advanceTimersByTime(2000));
			expect(message()).toBe("");
		});
	});

	test.each([undefined, false])(
		"keeps the fixed icon alongside children when withoutIcon is %s",
		(withoutIcon) => {
			const button = renderButton({
				withoutIcon,
				children: "結果をコピー",
			});
			expect(button.querySelector("svg")).not.toBeNull();
			expect(button.textContent).toBe("結果をコピー");
		},
	);

	test("uses only the supplied children when withoutIcon is true", () => {
		const button = renderButton({
			withoutIcon: true,
			children: createElement("span", null, "独自の表示"),
		});
		expect(button.querySelector("svg")).toBeNull();
		expect(button.querySelector("span")?.textContent).toBe("独自の表示");
	});
});
