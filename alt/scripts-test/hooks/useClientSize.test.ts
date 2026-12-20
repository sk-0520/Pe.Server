/** @jest-environment jsdom */
import { act, createElement } from "react";
import { createRoot, type Root } from "react-dom/client";
import {
	type ClientSize,
	useClientSize,
} from "../../scripts/hooks/useClientSize";

let clientSize: ClientSize | undefined;

function ClientSizeProbe(): null {
	clientSize = useClientSize();
	return null;
}

describe("useClientSize", () => {
	let root: Root;
	let originalWidth: number;
	let originalHeight: number;

	beforeEach(() => {
		originalWidth = window.innerWidth;
		originalHeight = window.innerHeight;
		clientSize = undefined;
		root = createRoot(document.createElement("div"));
	});

	afterEach(() => {
		act(() => root.unmount());
		Object.defineProperty(window, "innerWidth", {
			configurable: true,
			value: originalWidth,
		});
		Object.defineProperty(window, "innerHeight", {
			configurable: true,
			value: originalHeight,
		});
	});

	test("uses the current viewport immediately and updates on resize", () => {
		Object.defineProperty(window, "innerWidth", {
			configurable: true,
			value: 767,
		});
		Object.defineProperty(window, "innerHeight", {
			configurable: true,
			value: 600,
		});

		act(() => root.render(createElement(ClientSizeProbe)));
		expect(clientSize).toEqual({ width: 767, height: 600 });

		Object.defineProperty(window, "innerWidth", {
			configurable: true,
			value: 768,
		});
		act(() => window.dispatchEvent(new Event("resize")));

		expect(clientSize).toEqual({ width: 768, height: 600 });
	});
});
