import React from "react";
import type { JSX } from "react/jsx-runtime";
import { createRoot } from "react-dom/client";

/**
 * レンダリング処理
 *
 * @param container レンダリングコンテナ
 * @param page コンポーネント
 */
export function render(container: HTMLElement, page: () => JSX.Element) {
	const root = createRoot(container);

	root.render(React.createElement(page));
}

/**
 * SPA用のレンダリング処理
 *
 * @param page SPAで表示するページコンポーネント
 */
export function spa(page: () => JSX.Element) {
	const mainElement = document.getElementById("main");
	if (!mainElement) {
		throw new Error("Main element not found");
	}
	render(mainElement, page);
}
