import { Box, Typography } from "@mui/material";
import { Footer } from "../default/Footer";
import { Component, ReactNode } from "react";
import { JSX } from "react/jsx-runtime";
import { Title } from "../default/Title";
import { Navigator } from "../default/Navigator";

export interface DefaultPageProps {
	readonly children?: ReactNode;
}

export function DefaultPage(props: DefaultPageProps): JSX.Element {
	const { children } = props;

	const rawTitleElement = document.getElementsByTagName("title");
	if (rawTitleElement.length === 0) {
		throw new Error("Title element not found");
	}
	const title = rawTitleElement[0].dataset.title;

	return (
		<Box>
			<Title title={title} />
			{children}
			<Navigator />
			<Footer />
		</Box>
	);
};

