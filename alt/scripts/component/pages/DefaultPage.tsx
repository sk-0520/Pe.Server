import { Box } from "@mui/material";
import { Footer } from "../default/Footer";
import { Component, ReactNode } from "react";
import { JSX } from "react/jsx-runtime";
import { Title } from "../default/Title";
import { Navigator } from "../default/Navigator";
import { Contents } from "../default/Contents";

export interface DefaultPageProps {
	readonly children?: ReactNode;
}

export function DefaultPage(props: DefaultPageProps): JSX.Element {
	const { children } = props;

	const rawTitleElement = document.getElementsByTagName("title");
	if (rawTitleElement.length === 0) {
		throw new Error("Title element not found");
	}
	const rawTitle = rawTitleElement[0].dataset.title;

	return (
		<Box>
			<Title title={rawTitle} />
			<Contents>
				{children}
			</Contents>
			<Navigator />
			<Footer />
		</Box>
	);
};

